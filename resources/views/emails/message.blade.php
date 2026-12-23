{{-- One layout for every TayonSign email. Data: heading, lines[], quote, quote_by, code, button [label,url], button2, verify (Envelope), note, report (Recipient) --}}
@php
    $btn = 'background:#6366f1;color:#ffffff;text-decoration:none;padding:13px 26px;border-radius:999px;display:inline-block;font-weight:bold;font-size:15px;';
    $btn2 = 'color:#6366f1;text-decoration:none;padding:10px 18px;border-radius:999px;display:inline-block;border:1px solid #c7c8f8;font-size:14px;';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $subject }}</title></head>
<body style="margin:0;padding:0;background:#f3f4f8;font-family:Arial,Helvetica,sans-serif;color:#1a1d2e;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f8;padding:24px 12px;"><tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:14px;overflow:hidden;">
  <tr><td style="padding:22px 28px;border-bottom:1px solid #eceef5;">
    <span style="display:inline-block;background:#6366f1;color:#fff;font-weight:bold;padding:6px 12px;border-radius:8px;font-size:14px;">✍ TayonSign</span>
    <span style="color:#8a8fa8;font-size:12px;margin-left:6px;">{{ __('by Tayon') }}</span>
  </td></tr>
  <tr><td style="padding:26px 28px 8px;">
    <h1 style="margin:0 0 14px;font-size:21px;line-height:1.3;color:#1a1d2e;">{{ $heading }}</h1>
    @foreach (($lines ?? []) as $line)<p style="margin:0 0 12px;font-size:15px;line-height:1.55;">{{ $line }}</p>@endforeach
    @if (! empty($quote))
      <div style="margin:16px 0;padding:12px 16px;background:#f6f6fd;border-left:3px solid #6366f1;border-radius:6px;font-size:14px;line-height:1.5;color:#33374d;">{!! nl2br(e($quote)) !!}@if (! empty($quote_by))<div style="margin-top:6px;color:#8a8fa8;font-size:12px;">— {{ $quote_by }}</div>@endif</div>
    @endif
    @if (! empty($code))
      <p style="text-align:center;margin:22px 0;"><span style="font-family:'Courier New',monospace;font-size:30px;letter-spacing:8px;font-weight:bold;background:#f3f4f8;padding:10px 18px;border-radius:10px;">{{ $code }}</span></p>
    @endif
    @if (! empty($button))
      <p style="text-align:center;margin:26px 0 10px;"><a href="{{ $button[1] }}" style="{{ $btn }}">{{ $button[0] }}</a></p>
    @endif
    @if (! empty($button2))
      <p style="text-align:center;margin:8px 0 18px;"><a href="{{ $button2[1] }}" style="{{ $btn2 }}">{{ $button2[0] }}</a></p>
    @endif
    @if (! empty($verify) && $verify->verification_id)
      <p style="margin:18px 0 6px;font-size:13px;color:#555a72;">{{ __('Verification ID') }}: <strong style="font-family:'Courier New',monospace;">{{ $verify->verification_id }}</strong><br>
        <a href="{{ $verify->verifyUrl() }}" style="color:#6366f1;">{{ $verify->verifyUrl() }}</a></p>
    @endif
    @if (! empty($note))<p style="margin:16px 0 0;font-size:12.5px;line-height:1.5;color:#8a8fa8;">{{ $note }}</p>@endif
  </td></tr>
  <tr><td style="padding:18px 28px 24px;">
    <hr style="border:none;border-top:1px solid #eceef5;margin:0 0 14px;">
    @if (! empty($report))
      <p style="margin:0 0 8px;font-size:12px;line-height:1.5;color:#8a8fa8;">{{ __('You received this because :sender sent you a document through TayonSign, a free e-signature tool by Tayon. TayonSign never asks for passwords or payment details.', ['sender' => $envelope?->senderLabel()]) }}</p>
      <p style="margin:0;font-size:12px;color:#8a8fa8;">
        <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('report.show', $report->uuid) }}" style="color:#8a8fa8;">{{ __('Report abuse') }}</a> ·
        <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('unsubscribe.show', $report->uuid) }}" style="color:#8a8fa8;">{{ __('Stop emails from this sender') }}</a></p>
    @else
      <p style="margin:0;font-size:12px;color:#8a8fa8;">TayonSign · <a href="{{ url('/') }}" style="color:#8a8fa8;">{{ preg_replace('#^https?://#', '', url('/')) }}</a> · {{ __('A free tool by Tayon') }}</p>
    @endif
  </td></tr>
</table>
</td></tr></table>
</body></html>
