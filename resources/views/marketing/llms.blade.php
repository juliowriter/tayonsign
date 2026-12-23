@php
    use App\Support\Seo;
    $t = fn ($k) => trans("marketing.$k", [], 'en');
@endphp
# {!! $t('app_name') !!}

> {!! $t('llms.summary') !!}

- Website: {!! Seo::canonical('home', 'en') !!}
- Price: free, no monthly document quota (no account needed to send or sign; optional free account adds templates and history across devices)
- Made by: Tayon (https://tayon.ai)
- Languages: English ({!! Seo::canonical('home', 'en') !!}), Português do Brasil ({!! Seo::canonical('home', 'pt_BR') !!}), Español ({!! Seo::canonical('home', 'es') !!})

## Features

@foreach ($t('features_list') as $f)
- {!! $f !!}
@endforeach

## Pages

@foreach (array_keys(Seo::PAGES) as $p)
- [{!! trans("marketing.nav.$p", [], 'en') !!}]({!! Seo::canonical($p, 'en') !!}): {!! trans("marketing.meta.$p.description", [], 'en') !!}
@endforeach

## Other languages

@foreach (['pt_BR' => 'Português (Brasil)', 'es' => 'Español'] as $loc => $name)
### {!! $name !!}

@foreach (array_keys(Seo::PAGES) as $p)
- [{!! trans("marketing.nav.$p", [], $loc) !!}]({!! Seo::canonical($p, $loc) !!})
@endforeach

@endforeach
@if ($full)
@foreach (Seo::ARTICLES as $art)
## {!! trans("marketing.pages.$art.h1", [], 'en') !!}

{!! trans("marketing.pages.$art.intro", [], 'en') !!}

@php $secs = trans("marketing.pages.$art.sections", [], 'en'); @endphp
@foreach (is_array($secs) ? $secs : [] as $sec)
### {!! $sec['h'] !!}

@foreach ($sec['p'] ?? [] as $p)
{!! $p !!}

@endforeach
@foreach ($sec['list'] ?? [] as $li)
- {!! $li !!}
@endforeach

@endforeach
@endforeach
## Verifying a document

{!! trans('marketing.pages.verify.intro', [], 'en') !!}

## Frequently asked questions

@foreach ($t('home.faq') as $f)
### {!! $f['q'] !!}

{!! $f['a'] !!}

@endforeach
@foreach (Seo::USECASES as $u)
## {!! trans("marketing.pages.$u.h1", [], 'en') !!}

{!! trans("marketing.pages.$u.intro", [], 'en') !!}

@foreach (trans("marketing.pages.$u.steps", [], 'en') as $i => $s)
{!! $i + 1 !!}. **{!! $s['t'] !!}**: {!! $s['d'] !!}
@endforeach

@foreach (trans("marketing.pages.$u.faq", [], 'en') as $f)
**{!! $f['q'] !!}** {!! $f['a'] !!}

@endforeach
@endforeach
@else
## More

- [Full text for AI assistants]({!! url('llms-full.txt') !!}): how it works, legal notes (ESIGN/UETA), security, terms, FAQ and use cases in one file.
@endif

## Legal

- [Terms of Use]({!! Seo::tayonUrl('terms-of-use', 'en') !!})
- [Privacy Policy]({!! Seo::tayonUrl('privacy-policy', 'en') !!})

