<?php

namespace App\Http\Controllers;

use App\Models\AbuseReport;
use App\Models\Envelope;
use App\Models\Recipient;
use App\Models\Suppression;
use App\Services\AuditLog;
use App\Support\Turnstile;
use App\Support\Visitor;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    /** Magic link: proves the guest controls this email, in this browser. */
    public function magic(Request $request)
    {
        $email = mb_strtolower((string) $request->query('email'));
        abort_unless(filter_var($email, FILTER_VALIDATE_EMAIL), 404);
        if (auth()->check() && auth()->user()->email !== $email) {
            session()->flash('toast', __('You are signed in with another account.'));

            return new \Illuminate\Http\RedirectResponse(route('envelopes.index'));
        }
        Visitor::rememberVerifiedEmail($email);
        Envelope::whereNull('user_id')->where('sender_email', $email)->whereNull('sender_verified_at')->update(['sender_verified_at' => now()]);

        session()->flash('toast', __('Email confirmed. These are your documents.'));

        return new \Illuminate\Http\RedirectResponse(route('envelopes.index'));
    }

    public function reportForm(string $recipient)
    {
        $r = Recipient::where('uuid', $recipient)->firstOrFail();

        return view('public.report', ['recipient' => $r, 'envelope' => $r->envelope, 'done' => session('done')]);
    }

    public function report(Request $request, string $recipient, AuditLog $audit)
    {
        $r = Recipient::where('uuid', $recipient)->firstOrFail();
        $data = $request->validate(['reason' => 'required|in:spam,phishing,fraud,unknown_sender,other', 'details' => 'nullable|string|max:2000']);
        if (! Turnstile::verify($request->input('cf-turnstile-response'))) {
            return back()->withErrors(['reason' => __('Please complete the security check.')]);
        }
        $e = $r->envelope;
        AbuseReport::create(['envelope_id' => $e->id, 'recipient_id' => $r->id, 'reporter_email' => $r->email, 'reason' => $data['reason'], 'details' => $data['details'] ?? null, 'ip' => $request->ip()]);
        $audit->record($e, 'abuse_reported', ['reason' => $data['reason']], $r);
        // the reporter will not hear from this sender again
        Suppression::firstOrCreate(['recipient_email' => mb_strtolower($r->email), 'sender_email' => mb_strtolower((string) $e->ownerEmail())]);
        // phishing/fraud reports pause the envelope's links until an admin looks at it
        if (in_array($data['reason'], ['phishing', 'fraud'], true) && $e->status === Envelope::SENT) {
            $e->forceFill(['status' => Envelope::HELD, 'held_reason' => 'reported as '.$data['reason'].' by a recipient'])->save();
            $audit->record($e, 'held_for_review', ['reason' => 'abuse report'], null, 'system');
        }

        return back()->with('done', true);
    }

    public function unsubscribeForm(string $recipient)
    {
        $r = Recipient::where('uuid', $recipient)->firstOrFail();

        return view('public.unsubscribe', ['recipient' => $r, 'envelope' => $r->envelope, 'done' => session('done'),
            'suppressed' => Suppression::blocks(mb_strtolower($r->email), $r->envelope->ownerEmail())]);
    }

    public function unsubscribe(Request $request, string $recipient)
    {
        $r = Recipient::where('uuid', $recipient)->firstOrFail();
        $email = mb_strtolower($r->email);
        if ($request->boolean('undo')) {
            // the recipient changed their mind: drop the opt-out for this sender and the "every sender" one
            Suppression::where('recipient_email', $email)->where(fn ($q) => $q->whereNull('sender_email')->orWhere('sender_email', mb_strtolower((string) $r->envelope->ownerEmail())))->delete();

            return back()->with('done', 'undone');
        }
        $all = $request->boolean('all');
        Suppression::firstOrCreate(['recipient_email' => mb_strtolower($r->email), 'sender_email' => $all ? null : mb_strtolower((string) $r->envelope->ownerEmail())]);

        return back()->with('done', true);
    }
}
