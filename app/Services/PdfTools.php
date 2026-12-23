<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;

/** qpdf / pdfinfo wrappers. Untrusted PDFs are checked and rewritten before anyone sees them. */
class PdfTools
{
    /**
     * Validate and normalize an uploaded PDF into $out.
     * Returns ['pages' => n, 'page_sizes' => [[w,h],...]] or throws PdfRejected with a user-facing message.
     */
    public function normalize(string $in, string $out): array
    {
        $qpdf = config('simplesign.pdf.qpdf');
        $head = (string) file_get_contents($in, false, null, 0, 1024);
        if (! str_contains($head, '%PDF-')) {
            throw new PdfRejected(__('This file is not a PDF.'));
        }
        $enc = Process::timeout(30)->run([$qpdf, '--requires-password', $in]);
        // exit 0 = needs a password, 3 = encrypted without a user password, 2 = not encrypted
        if ($enc->exitCode() === 0) {
            throw new PdfRejected(__('This PDF is password-protected. Remove the password and upload it again.'));
        }
        $check = Process::timeout(60)->run([$qpdf, '--check', $in]);
        if (! in_array($check->exitCode(), [0, 3], true)) {
            throw new PdfRejected(__('This PDF is damaged and cannot be used. Try exporting it again as PDF.'));
        }
        // Rewrite: drop owner-password restrictions, no object streams (so FPDI can read it), a clean
        // xref, and form fields/annotations flattened into the page so what signers see is fixed.
        // JavaScript and actions never reach signers (pdf.js runs with scripting off) nor the final
        // PDF (FPDI imports page content only).
        $r = Process::timeout(120)->run([$qpdf, '--decrypt', '--object-streams=disable', '--compress-streams=y',
            '--generate-appearances', '--flatten-annotations=all', $in, $out]);
        if (! in_array($r->exitCode(), [0, 3], true) || ! is_file($out)) {
            throw new PdfRejected(__('This PDF could not be processed.'));
        }

        $info = $this->info($out);
        if ($info['pages'] < 1) {
            throw new PdfRejected(__('This PDF has no pages.'));
        }
        if ($info['pages'] > (int) config('simplesign.uploads.max_pages')) {
            throw new PdfRejected(__('This PDF has more than :n pages.', ['n' => config('simplesign.uploads.max_pages')]));
        }

        return $info;
    }

    /** ['pages' => n, 'page_sizes' => [[w,h] pt, rotation applied]] */
    public function info(string $file): array
    {
        $r = Process::timeout(60)->run([config('simplesign.pdf.pdfinfo'), '-f', '1', '-l', '100000', $file]);
        if (! $r->successful()) {
            throw new PdfRejected(__('This PDF could not be read.'));
        }
        $out = $r->output();
        preg_match('/^Pages:\s+(\d+)/m', $out, $m);
        $pages = (int) ($m[1] ?? 0);
        $sizes = [];
        preg_match_all('/^Page\s+(\d+) size:\s+([\d.]+) x ([\d.]+)/m', $out, $sm, PREG_SET_ORDER);
        preg_match_all('/^Page\s+(\d+) rot:\s+(\d+)/m', $out, $rm, PREG_SET_ORDER);
        $rot = [];
        foreach ($rm as $x) {
            $rot[(int) $x[1]] = (int) $x[2];
        }
        foreach ($sm as $x) {
            [$w, $h] = [round((float) $x[2], 2), round((float) $x[3], 2)];
            if (in_array(($rot[(int) $x[1]] ?? 0) % 180, [90], true)) {
                [$w, $h] = [$h, $w];
            }
            $sizes[] = [$w, $h];
        }

        return ['pages' => $pages, 'page_sizes' => $sizes ?: array_fill(0, $pages, [612, 792])];
    }

    public function sha256(string $file): string
    {
        return hash_file('sha256', $file);
    }
}
