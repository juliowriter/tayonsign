<?php

namespace App\Http\Controllers;

use App\Models\Envelope;
use App\Services\EnvelopeService;
use App\Services\PdfRejected;
use App\Services\PdfTools;
use App\Services\Vault;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** One PDF per request (the browser uploads files one at a time and shows progress). */
class UploadController extends Controller
{
    public function __construct(protected EnvelopeService $envelopes, protected PdfTools $pdf, protected Vault $vault) {}

    /** Upload the first PDF: creates a draft envelope and returns the editor URL. */
    public function create(Request $request): JsonResponse
    {
        // guests have not passed any human check yet (that happens when they send); stop obvious scripts here
        if (! auth()->check() && \App\Support\HumanCheck::looksScripted($request)) {
            \App\Support\HumanCheck::logBlocked('upload', 'scripted');

            return $this->error(__('Please upload from a web browser.'), 403);
        }
        $file = $this->file($request);
        if ($file instanceof JsonResponse) {
            return $file;
        }
        // validate before creating anything
        $probe = $this->vault->tempPath('.pdf');
        try {
            $this->pdf->normalize($file->getRealPath(), $probe);
        } catch (PdfRejected $e) {
            return $this->error($e->getMessage());
        } finally {
            @unlink($probe);
        }
        $envelope = $this->envelopes->createDraft((string) $file->getClientOriginalName());
        try {
            $this->envelopes->addDocument($envelope, $file->getRealPath(), (string) $file->getClientOriginalName());
        } catch (PdfRejected $e) {
            return $this->error($e->getMessage());
        }

        return response()->json(['ok' => true, 'redirect' => route('envelopes.edit', $envelope)]);
    }

    public function add(Request $request, Envelope $envelope): JsonResponse
    {
        abort_unless($envelope->isOwnedByVisitor(), 404);
        if (! $envelope->isDraft()) {
            return $this->error(__('This document was already sent and cannot be changed.'), 409);
        }
        $file = $this->file($request);
        if ($file instanceof JsonResponse) {
            return $file;
        }
        try {
            $doc = $this->envelopes->addDocument($envelope, $file->getRealPath(), (string) $file->getClientOriginalName());
        } catch (PdfRejected $e) {
            return $this->error($e->getMessage());
        }

        return response()->json(['ok' => true, 'document' => $doc->uuid]);
    }

    protected function file(Request $request)
    {
        $file = $request->file('file');
        if (! $file || ! $file->isValid()) {
            return $this->error(__('The upload failed. Try again.'));
        }
        if ($file->getSize() > (int) config('simplesign.uploads.max_mb') * 1048576) {
            return $this->error(__('The file is larger than :n MB.', ['n' => config('simplesign.uploads.max_mb')]), 413);
        }
        if (! in_array($file->getMimeType(), ['application/pdf', 'application/x-pdf'], true)) {
            return $this->error(__('Only PDF files can be uploaded.'));
        }

        return $file;
    }

    protected function error(string $msg, int $status = 422): JsonResponse
    {
        return response()->json(['ok' => false, 'error' => $msg], $status);
    }
}
