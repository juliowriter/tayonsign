<div class="ss-mk">
    @include('marketing.partials.steps', ['title' => trans('marketing.home.how_title'), 'steps' => trans('marketing.home.steps')])

    <section class="ss-mk-section">
        <h2 class="ss-mk-h2">{{ trans('marketing.home.features_title') }}</h2>
        <div class="ss-mk-grid">
            @foreach (trans('marketing.home.features') as $f)
                <div class="ss-mk-feature">
                    <i class="mdi {{ $f['i'] }}"></i>
                    <h3 class="ss-mk-h3">{{ $f['t'] }}</h3>
                    <p>{{ $f['d'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="ss-mk-section ss-mk-fair">
        <div class="ss-mk-fair-icon"><i class="mdi mdi-check-decagram"></i></div>
        <div>
            <h2 class="ss-mk-h2">{{ trans('marketing.home.trust_title') }}</h2>
            <p>{{ trans('marketing.home.trust_text') }}</p>
            <a href="{{ \App\Support\Seo::url('verify') }}">{{ trans('marketing.common.verify_cta') }} <i class="mdi mdi-arrow-right"></i></a>
        </div>
    </section>

    <section class="ss-mk-section ss-mk-fair">
        <div class="ss-mk-fair-icon"><i class="mdi mdi-scale-balance"></i></div>
        <div>
            <h2 class="ss-mk-h2">{{ trans('marketing.home.legal_title') }}</h2>
            <p>{{ trans('marketing.home.legal_text') }}</p>
            <a href="{{ \App\Support\Seo::url('legal') }}">{{ trans('marketing.common.read_legal') }} <i class="mdi mdi-arrow-right"></i></a>
        </div>
    </section>

    <section class="ss-mk-section ss-mk-fair">
        <div class="ss-mk-fair-icon"><i class="mdi mdi-account-box-outline"></i></div>
        <div>
            <h2 class="ss-mk-h2">{{ trans('marketing.home.tayon_title') }}</h2>
            <p>{{ trans('marketing.home.tayon_text') }}</p>
            <a href="{{ \App\Support\Seo::tayonUrl() }}?utm_source=simplesign&utm_medium=home&utm_campaign=crm" target="_blank" rel="noopener">{{ trans('marketing.common.tayon_cta') }} <i class="mdi mdi-arrow-right"></i></a>
        </div>
    </section>

    <div class="ss-mk-promo">@include('partials.promo', ['promoKey' => 'home'])</div>

    @include('marketing.partials.faq', ['faq' => \App\Support\Seo::faq('home')])

    @include('marketing.partials.related', ['page' => 'home'])

    <section class="ss-mk-section ss-mk-cta">
        <h2 class="ss-mk-h2">{{ trans('marketing.home.cta_title') }}</h2>
        <p>{{ trans('marketing.home.cta_text') }}</p>
        <a href="#start" class="btn btn-primary px-4" onclick="window.scrollTo({ top: 0, behavior: 'smooth' }); return false;"><i class="mdi mdi-file-upload-outline"></i> {{ trans('marketing.common.try') }}</a>
    </section>
</div>
