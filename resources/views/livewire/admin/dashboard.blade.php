<div>
    <div class="ss-page-head">
        <div>
            <h1 class="ss-title">{{ __('Dashboard') }}</h1>
            <p class="ss-subtitle">{{ __('Activity across all accounts and guests. Document contents are never shown here.') }}</p>
        </div>
        <div class="ss-seg">
            @foreach ([7, 30, 90] as $d)
                <button type="button" class="{{ $days === $d ? 'is-active' : '' }}" wire:click="$set('days', {{ $d }})">{{ __(':n days', ['n' => $d]) }}</button>
            @endforeach
        </div>
    </div>

    @if ($stats['abuse_open'] || $stats['held'])
        <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap"><span><i class="mdi mdi-alert-octagon-outline"></i> {{ __(':a open abuse report(s) · :h envelope(s) held for review', ['a' => $stats['abuse_open'], 'h' => $stats['held']]) }}</span>
            <a href="{{ route('admin.abuse') }}" class="btn btn-sm btn-light">{{ __('Review') }}</a></div>
    @endif

    <div class="ss-stats">
        <div class="ss-stat"><div class="ss-stat-label">{{ __('Sent today') }}</div><div class="ss-stat-value">{{ number_format($stats['sent_today']) }}</div><div class="ss-stat-foot">{{ __(':n in the period · :t total', ['n' => number_format($stats['sent_period']), 't' => number_format($stats['sent_total'])]) }}</div></div>
        <div class="ss-stat"><div class="ss-stat-label">{{ __('Completed') }}</div><div class="ss-stat-value">{{ number_format($stats['completed_period']) }}</div><div class="ss-stat-foot">{{ __(':p% completion rate', ['p' => $stats['completion_rate']]) }}</div></div>
        <div class="ss-stat"><div class="ss-stat-label">{{ __('Median time to complete') }}</div><div class="ss-stat-value">{{ $stats['median_minutes'] === null ? '–' : ($stats['median_minutes'] < 120 ? $stats['median_minutes'].' min' : round($stats['median_minutes'] / 60, 1).' h') }}</div><div class="ss-stat-foot">{{ __(':n signatures in the period', ['n' => number_format($stats['signatures'])]) }}</div></div>
        <div class="ss-stat"><div class="ss-stat-label">{{ __('Active senders') }}</div><div class="ss-stat-value">{{ number_format($stats['senders']) }}</div><div class="ss-stat-foot">{{ __(':p% of envelopes by guests', ['p' => $stats['guest_share']]) }}</div></div>
        <div class="ss-stat"><div class="ss-stat-label">{{ __('Accounts') }}</div><div class="ss-stat-value">{{ number_format($stats['users']) }}</div><div class="ss-stat-foot">{{ __('+:n new · :b blocked', ['n' => $stats['users_new'], 'b' => $stats['users_blocked']]) }}</div></div>
        <div class="ss-stat"><div class="ss-stat-label">{{ __('Emails') }}</div><div class="ss-stat-value">{{ number_format($stats['emails_sent']) }}</div><div class="ss-stat-foot {{ $stats['emails_failed'] ? 'text-danger' : '' }}">{{ __(':n failed', ['n' => number_format($stats['emails_failed'])]) }}</div></div>
        <div class="ss-stat"><div class="ss-stat-label">{{ __('Encrypted storage') }}</div><div class="ss-stat-value">{{ number_format($stats['storage'] / 1048576, 1) }} MB</div><div class="ss-stat-foot"><a href="{{ route('admin.health') }}">{{ __('System health') }}</a></div></div>
    </div>

    <div class="row">
        <div class="col-xl-8">
            <div class="ss-card">
                <h5 class="ss-card-title">{{ __('Envelopes sent and completed per day') }}</h5>
                <div wire:ignore id="chartSent" style="min-height: 300px"></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="ss-card">
                <h5 class="ss-card-title">{{ __('New accounts per day') }}</h5>
                <div wire:ignore id="chartSignups" style="min-height: 140px"></div>
            </div>
            <div class="ss-card ss-card--tight">
                @foreach ($breakdowns as $title => $rows)
                    @php $tot = max(1, $rows->sum()); @endphp
                    <h5 class="ss-card-title {{ $loop->first ? '' : 'mt-3' }}">{{ $title }}</h5>
                    @forelse ($rows as $k => $n)
                        <div class="mb-2">
                            <div class="d-flex justify-content-between" style="font-size:.85rem"><span>{{ $k }}</span><span class="ss-muted">{{ number_format($n) }} · {{ round($n / $tot * 100) }}%</span></div>
                            <div class="ss-progress"><div style="width: {{ $n / $tot * 100 }}%"></div></div>
                        </div>
                    @empty
                        <p class="ss-hint">{{ __('No data in this period.') }}</p>
                    @endforelse
                @endforeach
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-7">
            <div class="ss-card">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="ss-card-title mb-0">{{ __('Latest envelopes') }}</h5>
                    <a href="{{ route('admin.envelopes') }}" class="ss-hint">{{ __('See all') }} <i class="mdi mdi-arrow-right"></i></a>
                </div>
                <div class="ss-table-wrap">
                    <table class="ss-table">
                        <thead><tr><th>{{ __('Sent') }}</th><th>{{ __('Envelope') }}</th><th>{{ __('Owner') }}</th><th class="text-right">{{ __('Signed') }}</th></tr></thead>
                        <tbody>
                        @forelse ($recent as $e)
                            @php $sg = $e->recipients->where('role', 'signer'); @endphp
                            <tr>
                                <td class="text-nowrap">{{ $e->sent_at->diffForHumans() }}</td>
                                <td><a href="{{ route('admin.envelopes.show', $e) }}">{{ \Illuminate\Support\Str::limit($e->title, 40) }}</a> <span class="badge badge-{{ $e->statusClass() }}">{{ $e->statusLabel() }}</span></td>
                                <td>@if ($e->user)<a href="{{ route('admin.users.show', $e->user) }}">{{ $e->user->name }}</a>@else<span class="ss-pill ss-pill--muted">{{ __('Guest') }}</span> <span class="ss-hint">{{ $e->sender_email }}</span>@endif</td>
                                <td class="text-right">{{ $sg->where('status', 'signed')->count() }}/{{ $sg->count() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center ss-muted py-4">{{ __('Nothing sent yet.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="ss-card">
                <h5 class="ss-card-title">{{ __('Most active senders') }}</h5>
                <table class="ss-table">
                    <thead><tr><th>{{ __('Sender') }}</th><th class="text-right">{{ __('Envelopes') }}</th></tr></thead>
                    <tbody>
                    @forelse ($topSenders as $t)
                        <tr><td>@if ($t->user_id)<a href="{{ route('admin.users.show', $t->user_id) }}">{{ $t->sender_email }}</a>@else{{ $t->sender_email }} <span class="ss-pill ss-pill--muted">{{ __('Guest') }}</span>@endif</td><td class="text-right">{{ number_format($t->n) }}</td></tr>
                    @empty
                        <tr><td colspan="2" class="text-center ss-muted py-4">{{ __('No activity in this period.') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @php
        $chartData = ['series' => $series, 'labels' => ['accounts' => __('Sent by accounts'), 'guests' => __('Sent by guests'), 'completed' => __('Completed'), 'signups' => __('New accounts')]];
    @endphp
    <script id="dash-data" type="application/json">{!! json_encode($chartData, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) !!}</script>
</div>

@push('scripts')
<script src="{{ asset('plugins/apexcharts/apexcharts.min.js') }}"></script>
<script>
    (function () {
        var charts = [];
        function palette() {
            var dark = document.body.classList.contains('wl-dark');
            return {
                dark: dark,
                a: dark ? '#7c7ff5' : '#6366f1',
                b: dark ? '#14a5ba' : '#0e9fb5',
                surface: getComputedStyle(document.body).getPropertyValue('--ss-surface').trim() || (dark ? '#171a2b' : '#ffffff'),
                text: dark ? '#9aa0b8' : '#6b6d75',
                grid: dark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.06)'
            };
        }
        function render() {
            var el = document.getElementById('dash-data');
            if (!el || typeof ApexCharts === 'undefined') return;
            var d = JSON.parse(el.textContent), p = palette();
            charts.forEach(function (c) { c.destroy(); }); charts = [];
            var base = {
                chart: { type: 'bar', stacked: true, toolbar: { show: false }, fontFamily: 'Poppins, sans-serif', background: 'transparent', animations: { enabled: false } },
                theme: { mode: p.dark ? 'dark' : 'light' },
                plotOptions: { bar: { borderRadius: 4, borderRadiusApplication: 'end', borderRadiusWhenStacked: 'last', columnWidth: '62%' } },
                stroke: { show: true, width: 2, colors: [p.surface] },
                dataLabels: { enabled: false },
                grid: { borderColor: p.grid, strokeDashArray: 0, xaxis: { lines: { show: false } } },
                xaxis: { categories: d.series.labels, tickPlacement: 'on', tickAmount: 6, labels: { style: { colors: p.text }, rotate: 0, trim: false, hideOverlappingLabels: true }, axisBorder: { show: false }, axisTicks: { show: false } },
                yaxis: { min: 0, forceNiceScale: true, labels: { style: { colors: p.text }, formatter: function (v) { return Number.isInteger(v) ? v : ''; } } },
                tooltip: { shared: true, intersect: false, theme: p.dark ? 'dark' : 'light' },
                legend: { position: 'top', horizontalAlign: 'left', labels: { colors: p.text }, markers: { radius: 3 } }
            };
            var c1 = new ApexCharts(document.getElementById('chartSent'), Object.assign({}, base, {
                series: [{ name: d.labels.accounts, data: d.series.accounts, group: 'sent' }, { name: d.labels.guests, data: d.series.guests, group: 'sent' }, { name: d.labels.completed, data: d.series.completed, group: 'done' }],
                colors: [p.a, p.b, '#22c55e'],
                chart: Object.assign({}, base.chart, { height: 300 })
            }));
            var c2 = new ApexCharts(document.getElementById('chartSignups'), Object.assign({}, base, {
                series: [{ name: d.labels.signups, data: d.series.signups }],
                colors: [p.a],
                legend: { show: false },
                chart: Object.assign({}, base.chart, { height: 160, stacked: false }),
                xaxis: Object.assign({}, base.xaxis, { labels: { show: false } })
            }));
            c1.render(); c2.render(); charts = [c1, c2];
        }
        document.addEventListener('DOMContentLoaded', render);
        window.addEventListener('theme-changed', render);
        document.addEventListener('livewire:init', function () {
            Livewire.hook('morph.updated', function ({ el }) { if (el.id === 'dash-data') setTimeout(render, 0); });
        });
    })();
</script>
@endpush
