<div wire:poll.30s>
    <div class="ss-page-head"><div><h1 class="ss-title">{{ __('System health') }}</h1><p class="ss-subtitle">{{ __('Queue, sealing, email, audit checkpoints, disk and backups.') }}</p></div></div>
    <div class="ss-card p-0"><table class="ss-table mb-0"><tbody>
        @foreach ($checks as $c)
            <tr><td style="width:2rem"><i class="mdi {{ $c['ok'] ? 'mdi-check-circle text-success' : 'mdi-alert-circle text-danger' }}"></i></td><td>{{ $c['label'] }}</td><td class="ss-mono small">{{ $c['value'] }}</td></tr>
        @endforeach
    </tbody></table></div>
    <p class="ss-hint mt-2">{{ __('Recovery steps are in your operations runbook.') }}</p>
</div>
