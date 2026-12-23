{{-- $faq: [[q, a], …]. Native <details>: readable without JS and by crawlers. --}}
@if (! empty($faq))
    <section class="ss-mk-section" id="faq">
        <h2 class="ss-mk-h2">{{ trans('marketing.common.faq_title') }}</h2>
        <div class="ss-mk-faq">
            @foreach ($faq as $i => $f)
                <details @if ($i === 0) open @endif>
                    <summary><h3 class="ss-mk-h3">{{ $f['q'] }}</h3><i class="mdi mdi-chevron-down"></i></summary>
                    <p>{{ $f['a'] }}</p>
                </details>
            @endforeach
        </div>
    </section>
@endif
