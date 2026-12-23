{{-- Tayon promo slot. Pass $promoKey ('sidebar'|'home'); the admin preview passes an unsaved $promo. --}}
@php
    $promo ??= \App\Models\PromoSlot::forKey($promoKey);
@endphp
@if ($promo && $promo->isVisible())
    <aside class="ss-promo ss-promo--{{ $promo->key }} {{ $promo->key === 'home' && $promo->mode === 'html' ? 'ss-card ss-card--tight' : '' }}" aria-label="Tayon">
        @if ($promo->mode === 'html')
            {!! $promo->localizedHtml() !!}
        @else
            @php
                $sources = $promo->sources();
                $fallback = reset($sources);
                $alt = $promo->localizedAlt() ?: 'Tayon';
            @endphp
            @if ($promo->link_url)<a href="{{ $promo->link_url }}" target="_blank" rel="noopener" class="ss-promo-img">@else<div class="ss-promo-img">@endif
                <picture>
                    @foreach ($sources as $src)
                        @if ($src['media'] && count($sources) > 1)
                            <source media="{{ $src['media'] }}" srcset="{{ route('promo.image', $src['file']) }}" width="{{ $src['w'] }}" height="{{ $src['h'] }}">
                        @endif
                    @endforeach
                    <img src="{{ route('promo.image', $fallback['file']) }}" width="{{ $fallback['w'] }}" height="{{ $fallback['h'] }}" alt="{{ $alt }}" loading="lazy" decoding="async">
                </picture>
            @if ($promo->link_url)</a>@else</div>@endif
        @endif
    </aside>
@endif
