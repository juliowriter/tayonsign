<?php

namespace App\Livewire\Admin;

use App\Models\AuditCheckpoint;
use App\Models\EmailCheck;
use App\Models\EmailLog;
use App\Models\Envelope;
use App\Services\Sealer;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Health extends Component
{
    public function render()
    {
        $sealDir = config('simplesign.seal.dir');
        $certInfo = null;
        if (is_readable($sealDir.'/seal-cert.pem')) {
            $c = openssl_x509_parse((string) file_get_contents($sealDir.'/seal-cert.pem'));
            $certInfo = ['subject' => $c['subject']['CN'] ?? '?', 'valid_to' => date('Y-m-d', $c['validTo_time_t'] ?? 0)];
        }
        $lastSealed = Envelope::where('status', 'completed')->latest('completed_at')->first(['completed_at', 'seal_info']);
        $stuck = Envelope::where('status', 'sent')->whereDoesntHave('recipients', fn ($q) => $q->where('role', 'signer')->where('status', '!=', 'signed'))->where('updated_at', '<', now()->subMinutes(15))->count();
        $disk = @disk_free_space(storage_path());
        $hb = storage_path('app/last-backup');
        $backupAt = is_readable($hb) ? \Illuminate\Support\Carbon::parse(trim((string) file_get_contents($hb))) : null;

        $checks = [
            ['label' => __('Queue: pending jobs'), 'value' => DB::table('jobs')->count(), 'ok' => DB::table('jobs')->where('available_at', '<', now()->subMinutes(10)->timestamp)->count() === 0],
            ['label' => __('Queue: failed jobs'), 'value' => DB::table('failed_jobs')->count(), 'ok' => DB::table('failed_jobs')->where('failed_at', '>', now()->subDay())->count() === 0],
            ['label' => __('Envelopes stuck finalizing'), 'value' => $stuck, 'ok' => $stuck === 0],
            ['label' => __('Last seal'), 'value' => $lastSealed ? $lastSealed->completed_at->diffForHumans().' · TSA '.($lastSealed->seal_info['timestamp_tsa'] ?? ($lastSealed->seal_info['disabled'] ?? false ? 'disabled' : '?')) : '—', 'ok' => ! $lastSealed || ! empty($lastSealed->seal_info['signed'])],
            ['label' => __('Sealing certificate'), 'value' => $certInfo ? $certInfo['subject'].' · '.__('valid until :d', ['d' => $certInfo['valid_to']]) : __('missing'), 'ok' => $certInfo && $certInfo['valid_to'] > now()->addDays(60)->toDateString()],
            ['label' => __('Sealing enabled'), 'value' => app(Sealer::class)->enabled() ? __('yes') : __('no'), 'ok' => app(Sealer::class)->enabled()],
            ['label' => __('Emails failed (24 h)'), 'value' => EmailLog::where('status', 'failed')->where('created_at', '>', now()->subDay())->count(), 'ok' => EmailLog::where('status', 'failed')->where('created_at', '>', now()->subDay())->count() === 0],
            ['label' => __('Email validator fail-open (24 h)'), 'value' => EmailCheck::where('fail_open', true)->where('checked_at', '>', now()->subDay())->count(), 'ok' => EmailCheck::where('fail_open', true)->where('checked_at', '>', now()->subDay())->count() < 10],
            ['label' => __('Last audit checkpoint'), 'value' => ($cp = AuditCheckpoint::latest('day')->first()) ? $cp->day->toDateString().' · '.substr($cp->digest, 0, 16).'…' : '—', 'ok' => ! $cp || $cp->day->gte(now()->subDays(2)->startOfDay())],
            ['label' => __('Free disk space'), 'value' => $disk ? number_format($disk / 1073741824, 1).' GB' : '?', 'ok' => $disk && $disk > 5 * 1073741824],
            ['label' => __('Last successful backup'), 'value' => $backupAt ? $backupAt->diffForHumans().' ('.$backupAt->toDateTimeString().')' : __('never'), 'ok' => $backupAt && $backupAt->gt(now()->subHours(30))],
            ['label' => __('Tayon CRM API'), 'value' => config('services.tayon.sign_fake') ? __('demo mode') : config('services.tayon.sign_url'), 'ok' => true],
        ];

        return view('livewire.admin.health', ['checks' => $checks])->title(__('System health'));
    }
}
