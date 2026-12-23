<?php

namespace App\Services;

use App\Models\Envelope;
use App\Models\Field;
use App\Models\Recipient;
use App\Support\AuditText;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use setasign\Fpdi\Tcpdf\Fpdi;

/**
 * Builds the completed PDF: original pages with the signers' field values stamped on them, a
 * footer with the verification ID on every page, and the Certificate of Completion appended.
 * The standalone certificate is the same certificate pages plus the final document's hash.
 */
class Finalizer
{
    protected const FONT = 'dejavusans';

    protected array $temps = [];

    public function __construct(protected Vault $vault) {}

    /** Write the completed (unsealed) PDF to $out. */
    public function buildDocument(Envelope $envelope, string $out): void
    {
        $envelope->loadMissing(['documents', 'recipients', 'fields', 'signatures']);
        $pdf = $this->newPdf($envelope);
        $totalPages = $envelope->documents->sum('pages');
        $pageNo = 0;
        try {
            foreach ($envelope->documents as $doc) {
                $src = $this->temp($this->vault->toTemp($doc->path));
                $count = $pdf->setSourceFile($src);
                for ($p = 1; $p <= $count; $p++) {
                    $pageNo++;
                    $tpl = $pdf->importPage($p);
                    $size = $pdf->getTemplateSize($tpl);
                    [$w, $h] = [$size['width'], $size['height']];
                    $pdf->AddPage($w > $h ? 'L' : 'P', [$w, $h]);
                    $pdf->useTemplate($tpl, 0, 0, $w, $h);
                    foreach ($envelope->fields->where('document_id', $doc->id)->where('page', $p) as $field) {
                        $this->stampField($pdf, $envelope, $field, $w, $h);
                    }
                    $this->footer($pdf, $envelope, $w, $h, $pageNo, $totalPages);
                }
            }
            $this->certificatePages($pdf, $envelope, null);
            $pdf->Output($out, 'F');
        } finally {
            $this->cleanup();
        }
    }

    /** Write the standalone Certificate of Completion (includes the sealed document's SHA-256). */
    public function buildCertificate(Envelope $envelope, string $finalSha256, string $out): void
    {
        $envelope->loadMissing(['documents', 'recipients', 'fields', 'signatures']);
        $pdf = $this->newPdf($envelope);
        try {
            $this->certificatePages($pdf, $envelope, $finalSha256);
            $pdf->Output($out, 'F');
        } finally {
            $this->cleanup();
        }
    }

    protected function newPdf(Envelope $envelope): Fpdi
    {
        $pdf = new Fpdi('P', 'pt', 'LETTER', true, 'UTF-8');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetAutoPageBreak(false);
        $pdf->SetMargins(0, 0, 0);
        $pdf->SetCreator('TayonSign by Tayon (sign.tayon.app)');
        $pdf->SetAuthor($envelope->senderLabel());
        $pdf->SetTitle($envelope->title);
        $pdf->SetSubject('Verification ID '.$envelope->verification_id);
        $pdf->SetKeywords('TayonSign '.$envelope->verification_id);
        $pdf->setImageScale(1);

        return $pdf;
    }

    protected function stampField(Fpdi $pdf, Envelope $envelope, Field $f, float $pw, float $ph): void
    {
        $x = $f->x * $pw;
        $y = $f->y * $ph;
        $w = $f->w * $pw;
        $h = $f->h * $ph;
        $value = (string) $f->value;

        if (in_array($f->type, ['signature', 'initials'], true)) {
            $sig = $envelope->signatures->where('recipient_id', $f->recipient_id)->where('kind', $f->type)->sortByDesc('id')->first();
            if (! $sig || $value === '') {
                return;
            }
            $png = $this->temp($this->vault->toTemp($sig->path, '.png'));
            $pdf->Image($png, $x, $y, $w, $h * 0.86, 'PNG', '', '', true, 300, '', false, false, 0, 'LB');
            // small evidence caption under the mark, like a wet-ink signature line
            $pdf->SetTextColor(90, 96, 120);
            $pdf->SetFont(self::FONT, '', max(4, min(5.5, $h * 0.12)));
            $pdf->SetXY($x, $y + $h * 0.86);
            $pdf->Cell($w, $h * 0.14, 'TayonSign '.$envelope->verification_id, 0, 0, 'L', false, '', 1, false, 'T', 'T');
            $pdf->SetTextColor(0, 0, 0);

            return;
        }

        if ($f->type === 'checkbox') {
            $s = min($w, $h);
            $pdf->SetDrawColor(40, 40, 40);
            $pdf->SetLineWidth(0.6);
            $pdf->Rect($x, $y, $s, $s);
            if ($value === '1') {
                $pdf->SetFont('zapfdingbats', '', $s * 0.9);
                $pdf->SetXY($x, $y);
                $pdf->Cell($s, $s, '4', 0, 0, 'C', false, '', 0, false, 'T', 'M');
            }

            return;
        }

        if ($value === '') {
            return;
        }
        $size = max(5, min(12, $h * 0.62));
        $pdf->SetFont(self::FONT, '', $size);
        while ($size > 5 && $pdf->GetStringWidth($value) > $w - 2) {
            $size -= 0.5;
            $pdf->SetFontSize($size);
        }
        $pdf->SetTextColor(10, 10, 30);
        $pdf->SetXY($x, $y);
        $pdf->Cell($w, $h, $value, 0, 0, 'L', false, '', 1, false, 'T', 'M');
        $pdf->SetTextColor(0, 0, 0);
    }

    protected function footer(Fpdi $pdf, Envelope $envelope, float $w, float $h, int $page, int $total): void
    {
        $pdf->SetFont(self::FONT, '', 6.5);
        $pdf->SetTextColor(110, 115, 135);
        $text = 'TayonSign · '.__('Verification ID').' '.$envelope->verification_id.' · '.preg_replace('#^https?://#', '', $envelope->verifyUrl()).' · '.__('Page :n of :t', ['n' => $page, 't' => $total]);
        $pdf->SetXY(18, $h - 14);
        $pdf->Cell($w - 36, 10, $text, 0, 0, 'C', false, '', 1, false, 'T', 'M');
        $pdf->SetTextColor(0, 0, 0);
    }

    /** Certificate of Completion pages (HTML rendered by TCPDF). */
    protected function certificatePages(Fpdi $pdf, Envelope $envelope, ?string $finalSha256): void
    {
        $pdf->SetMargins(40, 40, 40);
        $pdf->SetAutoPageBreak(true, 46);
        $pdf->setPrintFooter(false);
        $pdf->AddPage('P', 'LETTER');

        $qr = (new QRCode(new QROptions([
            'outputType' => QROutputInterface::GDIMAGE_PNG,
            'scale' => 6,
            'outputBase64' => false,
            'eccLevel' => \chillerlan\QRCode\Common\EccLevel::M,
        ])))->render($envelope->verifyUrl());
        $qrFile = $this->temp($this->vault->tempPath('.png'));
        file_put_contents($qrFile, $qr);

        $sigImages = [];
        foreach ($envelope->signatures as $s) {
            $sigImages[$s->recipient_id][$s->kind] = $this->temp($this->vault->toTemp($s->path, '.png'));
        }

        $audit = app(AuditLog::class)->verify($envelope);
        $html = view('pdf.certificate', [
            'envelope' => $envelope,
            'qrFile' => $qrFile,
            'sigImages' => $sigImages,
            'finalSha256' => $finalSha256,
            'chain' => $audit,
            'events' => $envelope->events()->get(),
            'text' => new AuditText,
        ])->render();
        $pdf->SetFont(self::FONT, '', 8.5);
        $pdf->writeHTML($html, true, false, true, false, '');
    }

    protected function temp(string $path): string
    {
        $this->temps[] = $path;

        return $path;
    }

    protected function cleanup(): void
    {
        foreach ($this->temps as $t) {
            @unlink($t);
        }
        $this->temps = [];
    }
}
