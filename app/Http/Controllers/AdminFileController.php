<?php

namespace App\Http\Controllers;

use App\Models\AdminAction;
use App\Models\Envelope;
use App\Services\AuditLog;
use App\Services\Vault;
use Illuminate\Http\Request;

/** Break-glass: admins see metadata only; opening content needs a reason, which is logged twice. */
class AdminFileController extends Controller
{
    public function show(Request $request, Envelope $envelope, string $file, Vault $vault, AuditLog $audit)
    {
        // one-time grant created by Admin\EnvelopeShow::openFile (the reason is never put in the URL)
        $g = session()->pull('ss_break_glass.'.preg_replace('/[^A-Za-z0-9]/', '', (string) $request->query('grant')));
        $ok = is_array($g) && $g['envelope'] === $envelope->id && $g['file'] === $file && $g['admin'] === auth()->id() && $g['expires'] >= time();
        abort_unless($ok, 422, 'Open the file from the envelope page with a reason of at least 10 characters.');
        $reason = trim((string) $g['reason']);
        abort_if(mb_strlen($reason) < 10, 422, 'A reason of at least 10 characters is required.');
        abort_if($envelope->isPurged(), 410);
        if (in_array($file, ['final', 'certificate'], true)) {
            abort_unless($envelope->isCompleted(), 404);
            $path = $file === 'final' ? $envelope->final_path : $envelope->certificate_path;
            $name = $envelope->verification_id.'-'.$file.'.pdf';
        } else {
            $doc = $envelope->documents()->where('uuid', $file)->firstOrFail();
            [$path, $name] = [$doc->path, $doc->name];
        }
        AdminAction::log('envelope.file_access', 'envelope', $envelope->id, ['file' => $file, 'reason' => $reason]);
        $audit->record($envelope, 'admin_access', ['reason' => mb_substr($reason, 0, 300), 'file' => $file], null, 'admin', 'administrator #'.auth()->id());

        return $vault->response($path, $name);
    }
}
