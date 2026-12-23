<?php

namespace App\Livewire\Admin;

use App\Models\AbuseReport;
use App\Models\Document;
use App\Models\EmailLog;
use App\Models\Envelope;
use App\Models\Recipient;
use App\Models\Signature;
use App\Models\User;
use App\Services\Vault;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Dashboard extends Component
{
    public int $days = 30;

    public function render()
    {
        $days = in_array($this->days, [7, 30, 90], true) ? $this->days : 30;
        $since = now()->subDays($days - 1)->startOfDay();

        $sentPerDay = Envelope::where('sent_at', '>=', $since)
            ->selectRaw('DATE(sent_at) d, COUNT(*) n, SUM(CASE WHEN user_id IS NULL THEN 1 ELSE 0 END) guests')
            ->groupBy('d')->get()->keyBy('d');
        $donePerDay = Envelope::where('completed_at', '>=', $since)->selectRaw('DATE(completed_at) d, COUNT(*) n')->groupBy('d')->pluck('n', 'd');
        $signups = User::where('created_at', '>=', $since)->selectRaw('DATE(created_at) d, COUNT(*) n')->groupBy('d')->pluck('n', 'd');

        $series = ['labels' => [], 'accounts' => [], 'guests' => [], 'completed' => [], 'signups' => []];
        for ($d = $since->copy(); $d->lte(now()); $d->addDay()) {
            $k = $d->toDateString();
            $series['labels'][] = $d->translatedFormat('M j');
            $series['accounts'][] = (int) ($sentPerDay[$k]->n ?? 0) - (int) ($sentPerDay[$k]->guests ?? 0);
            $series['guests'][] = (int) ($sentPerDay[$k]->guests ?? 0);
            $series['completed'][] = (int) ($donePerDay[$k] ?? 0);
            $series['signups'][] = (int) ($signups[$k] ?? 0);
        }

        $sentPeriod = Envelope::where('sent_at', '>=', $since)->count();
        $completedOfSent = Envelope::where('sent_at', '>=', $since)->where('status', Envelope::COMPLETED)->count();
        $durations = Envelope::where('completed_at', '>=', $since)->whereNotNull('sent_at')->latest('completed_at')->limit(2000)
            ->get(['sent_at', 'completed_at'])->map(fn ($e) => $e->sent_at->diffInMinutes($e->completed_at))->sort()->values();
        $median = $durations->count() ? $durations[intdiv($durations->count(), 2)] : null;

        $stats = [
            'sent_today' => Envelope::where('sent_at', '>=', today())->count(),
            'sent_period' => $sentPeriod,
            'sent_total' => Envelope::whereNotNull('sent_at')->count(),
            'completed_period' => Envelope::where('completed_at', '>=', $since)->count(),
            'completion_rate' => $sentPeriod ? round($completedOfSent / $sentPeriod * 100) : 0,
            'median_minutes' => $median,
            'signatures' => Recipient::where('signed_at', '>=', $since)->count(),
            'senders' => Envelope::where('sent_at', '>=', $since)->selectRaw("COUNT(DISTINCT COALESCE(CAST(user_id AS CHAR), sender_email)) n")->value('n'),
            'guest_share' => $sentPeriod ? round(Envelope::where('sent_at', '>=', $since)->whereNull('user_id')->count() / $sentPeriod * 100) : 0,
            'users' => User::count(),
            'users_new' => User::where('created_at', '>=', $since)->count(),
            'users_blocked' => User::where('status', 'blocked')->count(),
            'emails_sent' => EmailLog::where('created_at', '>=', $since)->where('status', 'sent')->count(),
            'emails_failed' => EmailLog::where('created_at', '>=', $since)->where('status', 'failed')->count(),
            'abuse_open' => AbuseReport::where('status', 'open')->count(),
            'held' => Envelope::where('status', Envelope::HELD)->count(),
            'storage' => Cache::remember('admin:vault-bytes', 600, fn () => app(Vault::class)->bytesUsed()),
        ];

        $breakdowns = [
            __('Status (sent in period)') => Envelope::where('sent_at', '>=', $since)->selectRaw('status k, COUNT(*) n')->groupBy('status')->pluck('n', 'k')->mapWithKeys(fn ($n, $k) => [(new Envelope(['status' => $k]))->statusLabel() => $n]),
            __('Document source') => Document::where('created_at', '>=', $since)->selectRaw('source k, COUNT(*) n')->groupBy('source')->pluck('n', 'k')->mapWithKeys(fn ($n, $k) => [['upload' => __('Upload'), 'tayon' => 'Tayon CRM', 'template' => __('Template')][$k] ?? $k => $n]),
            __('Signature method') => Signature::where('created_at', '>=', $since)->selectRaw('method k, COUNT(*) n')->groupBy('method')->pluck('n', 'k')->mapWithKeys(fn ($n, $k) => [['typed' => __('Typed'), 'drawn' => __('Drawn'), 'uploaded' => __('Uploaded image')][$k] ?? $k => $n]),
            __('Signer identity check') => Recipient::where('role', 'signer')->where('created_at', '>=', $since)->selectRaw('auth k, COUNT(*) n')->groupBy('auth')->pluck('n', 'k')->mapWithKeys(fn ($n, $k) => [['link' => __('Email link'), 'email_otp' => __('Email link + access code')][$k] ?? $k => $n]),
        ];

        $topSenders = Envelope::where('sent_at', '>=', $since)
            ->selectRaw('user_id, sender_email, COUNT(*) n')->groupBy('user_id', 'sender_email')->orderByDesc('n')->limit(8)->get();
        $recent = Envelope::whereNotNull('sent_at')->with(['user:id,name,email', 'recipients:id,envelope_id,status,role'])->latest('sent_at')->limit(8)->get();

        return view('livewire.admin.dashboard', compact('stats', 'series', 'breakdowns', 'topSenders', 'recent', 'days'))->title(__('Dashboard'));
    }
}
