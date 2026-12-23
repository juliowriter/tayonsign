<?php

namespace App\Jobs;

use App\Http\Controllers\FileController;
use App\Models\Envelope;
use App\Models\Export;
use App\Models\User;
use App\Services\AuditLog;
use App\Services\Notifier;
use App\Services\Vault;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Str;
use ZipArchive;

/** "Export everything": every document, certificate and audit trail of an account in one ZIP. */
class ExportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $timeout = 1800;

    public function __construct(public int $exportId) {}

    public function handle(Vault $vault, AuditLog $audit, Notifier $notify): void
    {
        $x = Export::find($this->exportId);
        $user = $x ? User::find($x->user_id) : null;
        if (! $x || ! $user || $x->status !== 'pending') {
            return;
        }
        $zipPath = $vault->tempPath('.zip');
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $temps = [];
        $n = 0;
        $index = [];
        foreach (Envelope::where('user_id', $user->id)->whereNull('purged_at')->with('documents')->cursor() as $e) {
            $dir = ($e->sent_at ?? $e->created_at)->format('Y-m-d').' '.Str::limit(preg_replace('/[^\pL\pN _.-]+/u', '', $e->title), 60, '').' '.($e->verification_id ?: substr($e->uuid, 0, 8));
            if ($e->isCompleted()) {
                $zip->addFile($temps[] = $vault->toTemp($e->final_path), "$dir/signed.pdf");
                $zip->addFile($temps[] = $vault->toTemp($e->certificate_path), "$dir/certificate-of-completion.pdf");
            }
            foreach ($e->documents as $d) {
                if ($d->path) {
                    $zip->addFile($temps[] = $vault->toTemp($d->path), "$dir/original/".preg_replace('/[\/\\\\]/', '-', $d->name));
                }
            }
            $json = app(FileController::class)->auditJsonFor($e)->getContent();
            $zip->addFromString("$dir/audit-trail.json", $json);
            $index[] = ['folder' => $dir, 'title' => $e->title, 'status' => $e->status, 'verification_id' => $e->verification_id, 'verify_url' => $e->verifyUrl(), 'final_sha256' => $e->final_sha256];
            $n++;
        }
        $zip->addFromString('index.json', json_encode(['exported_at' => now()->toIso8601String(), 'account' => $user->email, 'envelopes' => $index], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        $zip->addFromString('README.txt', "TayonSign export\n\nEach folder holds one envelope: the sealed signed PDF, its Certificate of Completion,\nthe original PDFs and the full hash-chained audit trail (JSON).\nCheck any signed PDF at its verify_url (index.json) or by opening the signature panel in a PDF reader.\n");
        $zip->close();
        foreach ($temps as $t) {
            @unlink($t);
        }
        $rel = 'exports/'.$x->uuid.'.zip';
        $vault->putFile($zipPath, $rel);
        $x->forceFill(['status' => 'ready', 'path' => $rel, 'bytes' => filesize($zipPath), 'envelopes' => $n, 'expires_at' => now()->addDays((int) config('simplesign.retention.export_ttl_days'))])->save();
        @unlink($zipPath);
        $notify->exportReady($user, $x);
    }

    public function failed(\Throwable $e): void
    {
        Export::whereKey($this->exportId)->update(['status' => 'failed']);
    }
}
