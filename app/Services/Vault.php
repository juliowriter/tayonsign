<?php

namespace App\Services;

use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Encrypted file store for every document, signature image and evidence file.
 *
 * Format (per file): "SSV1" | nonce(24) | secretbox(file key, master key)(48) | secretstream header(24) | chunks
 * Each chunk: uint32 BE length | XChaCha20-Poly1305 ciphertext. The last chunk carries TAG_FINAL,
 * so truncation is detected. Every file has its own random key, wrapped with SS_VAULT_KEY
 * (separate from APP_KEY). Paths are relative to config('simplesign.vault.root').
 */
class Vault
{
    protected const MAGIC = 'SSV1';

    protected const CHUNK = 65536;

    protected function masterKey(): string
    {
        $key = base64_decode((string) config('simplesign.vault.key'), true);
        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new RuntimeException('SS_VAULT_KEY must be base64 of 32 random bytes.');
        }

        return $key;
    }

    public function root(): string
    {
        return rtrim((string) config('simplesign.vault.root'), '/');
    }

    public function absolute(string $rel): string
    {
        if (str_contains($rel, '..') || str_starts_with($rel, '/')) {
            throw new RuntimeException('Invalid vault path.');
        }

        return $this->root().'/'.$rel;
    }

    public function exists(string $rel): bool
    {
        return is_file($this->absolute($rel));
    }

    /** Encrypt a plaintext file into the vault. */
    public function putFile(string $sourcePath, string $rel): void
    {
        $in = fopen($sourcePath, 'rb');
        if (! $in) {
            throw new RuntimeException('Cannot read '.$sourcePath);
        }
        try {
            $this->write($rel, function (callable $push) use ($in) {
                while (! feof($in)) {
                    $chunk = fread($in, self::CHUNK);
                    if ($chunk === false) {
                        throw new RuntimeException('Read error.');
                    }
                    $push($chunk, feof($in));
                }
            });
        } finally {
            fclose($in);
        }
    }

    public function putContents(string $contents, string $rel): void
    {
        $this->write($rel, function (callable $push) use ($contents) {
            $len = strlen($contents);
            if ($len === 0) {
                $push('', true);

                return;
            }
            for ($o = 0; $o < $len; $o += self::CHUNK) {
                $push(substr($contents, $o, self::CHUNK), $o + self::CHUNK >= $len);
            }
        });
    }

    protected function write(string $rel, callable $producer): void
    {
        $abs = $this->absolute($rel);
        if (! is_dir(dirname($abs)) && ! mkdir(dirname($abs), 0770, true) && ! is_dir(dirname($abs))) {
            throw new RuntimeException('Cannot create vault folder.');
        }
        $fileKey = sodium_crypto_secretstream_xchacha20poly1305_keygen();
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $wrapped = sodium_crypto_secretbox($fileKey, $nonce, $this->masterKey());
        [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($fileKey);
        sodium_memzero($fileKey);

        $tmp = $abs.'.tmp-'.bin2hex(random_bytes(4));
        $out = fopen($tmp, 'wb');
        fwrite($out, self::MAGIC.$nonce.$wrapped.$header);
        $sawFinal = false;
        $producer(function (string $chunk, bool $final) use (&$state, $out, &$sawFinal) {
            $tag = $final ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE;
            $c = sodium_crypto_secretstream_xchacha20poly1305_push($state, $chunk, '', $tag);
            fwrite($out, pack('N', strlen($c)).$c);
            $sawFinal = $sawFinal || $final;
        });
        if (! $sawFinal) {
            $c = sodium_crypto_secretstream_xchacha20poly1305_push($state, '', '', SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL);
            fwrite($out, pack('N', strlen($c)).$c);
        }
        fflush($out);
        fclose($out);
        @chmod($tmp, 0660);
        rename($tmp, $abs);
    }

    /** Decrypt chunk by chunk, calling $sink for each plaintext piece. */
    public function stream(string $rel, callable $sink): void
    {
        $in = fopen($this->absolute($rel), 'rb');
        if (! $in) {
            throw new RuntimeException('Vault file missing.');
        }
        try {
            $head = fread($in, 4 + 24 + 48 + 24);
            if (strlen($head) !== 100 || substr($head, 0, 4) !== self::MAGIC) {
                throw new RuntimeException('Not a vault file.');
            }
            $fileKey = sodium_crypto_secretbox_open(substr($head, 28, 48), substr($head, 4, 24), $this->masterKey());
            if ($fileKey === false) {
                throw new RuntimeException('Vault key mismatch.');
            }
            $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull(substr($head, 76, 24), $fileKey);
            sodium_memzero($fileKey);
            $final = false;
            while (! $final) {
                $lenRaw = fread($in, 4);
                if ($lenRaw === false || strlen($lenRaw) !== 4) {
                    throw new RuntimeException('Vault file truncated.');
                }
                $len = unpack('N', $lenRaw)[1];
                $c = $len > 0 ? $this->readExactly($in, $len) : '';
                $res = sodium_crypto_secretstream_xchacha20poly1305_pull($state, $c);
                if ($res === false) {
                    throw new RuntimeException('Vault file corrupted.');
                }
                [$plain, $tag] = $res;
                $sink($plain);
                $final = $tag === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL;
            }
        } finally {
            fclose($in);
        }
    }

    protected function readExactly($h, int $len): string
    {
        $buf = '';
        while (strlen($buf) < $len && ! feof($h)) {
            $buf .= fread($h, $len - strlen($buf));
        }
        if (strlen($buf) !== $len) {
            throw new RuntimeException('Vault file truncated.');
        }

        return $buf;
    }

    public function get(string $rel): string
    {
        $buf = '';
        $this->stream($rel, function (string $p) use (&$buf) {
            $buf .= $p;
        });

        return $buf;
    }

    /** Decrypt to a temporary plaintext file (caller deletes it). */
    public function toTemp(string $rel, string $suffix = '.pdf'): string
    {
        $tmp = $this->tempPath($suffix);
        $out = fopen($tmp, 'wb');
        try {
            $this->stream($rel, fn (string $p) => fwrite($out, $p));
        } finally {
            fclose($out);
        }

        return $tmp;
    }

    public function tempPath(string $suffix = ''): string
    {
        $dir = storage_path('app/private/tmp');
        if (! is_dir($dir)) {
            mkdir($dir, 0770, true);
        }

        return $dir.'/'.bin2hex(random_bytes(12)).$suffix;
    }

    public function sha256(string $rel): string
    {
        $ctx = hash_init('sha256');
        $this->stream($rel, fn (string $p) => hash_update($ctx, $p));

        return hash_final($ctx);
    }

    public function delete(string $rel): void
    {
        $abs = $this->absolute($rel);
        if (is_file($abs)) {
            unlink($abs);
        }
    }

    public function deleteDir(string $rel): void
    {
        $abs = $this->absolute(trim($rel, '/'));
        if (! is_dir($abs)) {
            return;
        }
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($abs, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) {
            $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
        }
        rmdir($abs);
    }

    /** Stream a decrypted file to the browser. */
    public function response(string $rel, string $filename, string $mime = 'application/pdf', bool $download = false): StreamedResponse
    {
        $disposition = ($download ? 'attachment' : 'inline').'; filename="'.addcslashes($filename, '"\\').'"; filename*=UTF-8\'\''.rawurlencode($filename);

        return new StreamedResponse(function () use ($rel) {
            $this->stream($rel, function (string $p) {
                echo $p;
                flush();
            });
        }, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => $disposition,
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    public function bytesUsed(): int
    {
        $root = $this->root();
        if (! is_dir($root)) {
            return 0;
        }
        $total = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)) as $f) {
            $total += $f->getSize();
        }

        return $total;
    }
}
