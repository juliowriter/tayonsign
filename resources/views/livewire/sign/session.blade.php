<div>
    @php $sender = $envelope->senderLabel(); @endphp

    @if ($state === 'otp')
        <div class="ss-signcard">
            <i class="mdi mdi-shield-key-outline ss-big-icon"></i>
            <h1 class="ss-title">{{ __('Confirm it is you') }}</h1>
            <p>{{ __(':sender asked TayonSign to confirm your email before you open “:title”.', ['sender' => $sender, 'title' => $envelope->title]) }}</p>
            @if (! $otpSent)
                <button type="button" class="btn btn-primary" wire:click="sendOtp" wire:loading.attr="disabled"><i class="mdi mdi-email-fast"></i> {{ __('Email me a code at :email', ['email' => $recipient->email]) }}</button>
            @else
                <form wire:submit="verifyOtp" class="input-group mx-auto" style="max-width:320px">
                    <input type="text" inputmode="numeric" maxlength="6" class="form-control @error('otp') is-invalid @enderror" wire:model="otp" placeholder="123456" autocomplete="one-time-code" autofocus>
                    <div class="input-group-append"><button class="btn btn-primary" type="submit">{{ __('Continue') }}</button></div>
                </form>
                <button type="button" class="btn btn-sm btn-link" wire:click="sendOtp">{{ __('Send a new code') }}</button>
            @endif
            @error('otp')<div class="text-danger mt-2">{{ $message }}</div>@enderror
        </div>

    @elseif ($state === 'consent')
        <div class="ss-signcard ss-signcard--wide">
            <p class="ss-muted mb-1">{{ __(':sender (:email) sent you', ['sender' => $sender, 'email' => $envelope->ownerEmail()]) }}</p>
            <h1 class="ss-title">{{ $envelope->title }}</h1>
            @if ($envelope->message)<blockquote class="ss-quote">{!! nl2br(e($envelope->message)) !!}</blockquote>@endif
            <h2 class="ss-card-title mt-3"><i class="mdi mdi-scale-balance text-primary"></i> {{ $disclosure->title }}</h2>
            <div class="ss-disclosure">{!! $disclosure->html() !!}</div>
            <form wire:submit="consent">
                <label class="custom-control custom-checkbox my-3">
                    <input type="checkbox" class="custom-control-input" id="agree" wire:model="agree">
                    <span class="custom-control-label" for="agree">{{ __('I agree to use electronic records and signatures for this document, and I have read the Electronic Records and Signature Disclosure.') }}</span>
                </label>
                @error('agree')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                <button type="submit" class="btn btn-primary btn-lg"><i class="mdi mdi-arrow-right"></i> {{ __('Continue to the document') }}</button>
            </form>
            @include('livewire.sign.partials.decline')
        </div>

    @elseif ($state === 'sign')
        @include('partials.pdf-assets')
        @assets<script src="{{ asset('plugins/signature-pad/signature_pad.umd.min.js') }}"></script>@endassets
        <div wire:ignore x-data="ssSigner({ docs: @js($docs), fields: @js($fields), adopted: @js((object) $adopted), name: @js($recipient->name), initials: @js($initials),
                texts: { empty: @js(__('Create your signature first.')), failed: @js(__('Something went wrong. Try again.')), badImage: @js(__('Use a PNG or JPG image under 4 MB.')),
                         finishTitle: @js(__('Finish signing?')), finishHtml: @js('<p>'.e(__('By selecting Finish, I am signing “:title” electronically. I agree that my electronic signature is the legal equivalent of my handwritten signature on this document.', ['title' => $envelope->title])).'</p>'),
                         finishYes: @js(__('Finish')), cancel: @js(__('Review again')) } })">
            <div class="ss-signbar">
                <div class="ss-signbar-title"><strong>{{ $envelope->title }}</strong><span class="ss-muted small d-none d-md-inline"> · {{ __('from :sender', ['sender' => $sender]) }}</span></div>
                <div class="d-flex align-items-center" style="gap:.5rem">
                    <span class="ss-muted small" x-show="remaining() > 0" x-text="@js(__('Required fields left:')) + ' ' + remaining()"></span>
                    <button type="button" class="btn btn-outline-primary btn-sm" x-show="remaining() > 0" x-on:click="nextField()"><i class="mdi mdi-arrow-down"></i> {{ __('Next field') }}</button>
                    <button type="button" class="btn btn-primary" x-on:click="finish()" :disabled="busy"><i class="mdi mdi-check"></i> {{ __('Finish') }}</button>
                </div>
            </div>
            <template x-if="errors.length"><div class="alert alert-danger mt-2"><template x-for="e in errors"><div x-text="e"></div></template></div></template>
            @if ($envelope->message)<blockquote class="ss-quote mt-2">{!! nl2br(e($envelope->message)) !!}</blockquote>@endif

            <div class="ss-signpages" x-ref="pages">
                <template x-for="d in docs" :key="d.uuid">
                    <section class="ss-docpages">
                        <div class="ss-docpages-name"><i class="mdi mdi-file-pdf-box"></i> <span x-text="d.name"></span>
                            <a class="ss-muted small ml-2" :href="@js(route('sign.download', [$token, 'original'])) + '?d=' + d.uuid"><i class="mdi mdi-download"></i> {{ __('Download') }}</a></div>
                        <template x-for="p in d.pages" :key="d.uuid + p">
                            <div class="ss-page" :style="'aspect-ratio:' + d.sizes[p - 1][0] + '/' + d.sizes[p - 1][1]">
                                <canvas :data-url="d.url" :data-ss-page="p"></canvas>
                                <template x-for="f in pageFields(d.uuid, p)" :key="f.uuid">
                                    <div class="ss-sfield" :class="['ss-sfield--' + f.type, isDone(f) ? 'is-done' : '', f.required ? 'is-required' : '']" :style="style(f)">
                                        <template x-if="f.type === 'signature' || f.type === 'initials'">
                                            <button type="button" class="ss-sfield-sig" :id="'f-' + f.uuid" x-on:click="clickSig(f)" :title="f.label">
                                                <template x-if="values[f.uuid] && adopted[f.type]"><img :src="adopted[f.type]" alt=""></template>
                                                <template x-if="!(values[f.uuid] && adopted[f.type])"><span><i class="mdi" :class="f.type === 'signature' ? 'mdi-draw' : 'mdi-signature-text'"></i> <span x-text="f.type === 'signature' ? @js(__('Sign')) : @js(__('Initial'))"></span></span></template>
                                            </button>
                                        </template>
                                        <template x-if="f.auto"><div class="ss-sfield-auto" :id="'f-' + f.uuid" tabindex="-1" x-text="values[f.uuid]"></div></template>
                                        <template x-if="f.type === 'text' || f.type === 'company'"><input type="text" :id="'f-' + f.uuid" x-model="values[f.uuid]" :placeholder="f.label" maxlength="1000" :aria-label="f.label"></template>
                                        <template x-if="f.type === 'checkbox'"><button type="button" class="ss-sfield-check" :id="'f-' + f.uuid" x-on:click="toggle(f)" :aria-pressed="values[f.uuid] === '1'" :title="f.label"><i class="mdi" :class="values[f.uuid] === '1' ? 'mdi-check-bold' : ''"></i></button></template>
                                        <template x-if="f.type === 'checkbox' && f.label && f.label !== @js(\App\Models\Field::typeLabel('checkbox'))"><span class="ss-sfield-checklabel" x-text="f.label + (f.required ? ' *' : '')" x-on:click="toggle(f)"></span></template>
                                        <template x-if="f.type === 'dropdown' || f.type === 'radio'">
                                            <select :id="'f-' + f.uuid" x-model="values[f.uuid]" :aria-label="f.label"><option value="" x-text="f.label"></option><template x-for="c in f.choices"><option :value="c" x-text="c"></option></template></select>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </section>
                </template>
            </div>

            <div class="ss-signfoot">
                <button type="button" class="btn btn-primary btn-lg" x-on:click="finish()" :disabled="busy"><i class="mdi mdi-check"></i> {{ __('Finish') }}</button>
            </div>

            {{-- adopt signature / initials --}}
            <div class="ss-modal" x-show="padOpen" x-cloak x-on:keydown.escape.window="padOpen = false">
                <div class="ss-modal-dialog">
                    <header class="ss-modal-head"><strong x-text="padKind === 'signature' ? @js(__('Adopt your signature')) : @js(__('Adopt your initials'))"></strong>
                        <button type="button" class="ss-modal-close" x-on:click="padOpen = false" aria-label="{{ __('Close') }}"><i class="mdi mdi-close"></i></button></header>
                    <div class="ss-modal-body">
                        <div class="ss-tabs mb-2">
                            <button type="button" :class="{ 'is-active': padTab === 'type' }" x-on:click="padTab = 'type'"><i class="mdi mdi-keyboard-outline"></i> {{ __('Type') }}</button>
                            <button type="button" :class="{ 'is-active': padTab === 'draw' }" x-on:click="padTab = 'draw'; $nextTick(() => initDraw())"><i class="mdi mdi-gesture"></i> {{ __('Draw') }}</button>
                            <button type="button" :class="{ 'is-active': padTab === 'upload' }" x-on:click="padTab = 'upload'"><i class="mdi mdi-image-outline"></i> {{ __('Upload') }}</button>
                        </div>
                        <div x-show="padTab === 'type'">
                            <input type="text" class="form-control mb-2" x-model="typed" maxlength="80" :aria-label="@js(__('Your name'))">
                            <div class="ss-fontpick">
                                @foreach (['dancing-script', 'great-vibes', 'caveat', 'homemade-apple'] as $font)
                                    <button type="button" :class="{ 'is-active': font === '{{ $font }}' }" :aria-pressed="font === '{{ $font }}'" x-on:click="font = '{{ $font }}'" :style="'font-family:&quot;' + fontFamily('{{ $font }}') + '&quot;'" x-text="typed || '{{ addslashes($recipient->name) }}'"></button>
                                @endforeach
                            </div>
                        </div>
                        <div x-show="padTab === 'draw'">
                            <canvas x-ref="draw" class="ss-drawpad"></canvas>
                            <button type="button" class="btn btn-sm btn-link px-0" x-on:click="pad && pad.clear()"><i class="mdi mdi-eraser"></i> {{ __('Clear') }}</button>
                        </div>
                        <div x-show="padTab === 'upload'">
                            <input type="file" accept="image/png,image/jpeg,image/webp" class="form-control-file mb-2" x-on:change="uploadPick($event.target.files[0])">
                            <p class="ss-hint">{{ __('A photo or scan of your own signature on white paper. The white background is removed.') }}</p>
                            <template x-if="uploadData"><img :src="uploadData" alt="" class="ss-upload-preview"></template>
                        </div>
                        <p class="ss-hint mt-3">{{ __('By selecting Adopt and sign, I agree that this mark is my electronic signature (or initials) and that it is as valid as my handwritten signature for this document.') }}</p>
                        <template x-if="errors.length"><div class="text-danger small mb-2" x-text="errors[0]"></div></template>
                        <button type="button" class="btn btn-primary" x-on:click="adopt()" :disabled="busy"><i class="mdi mdi-check"></i> {{ __('Adopt and sign') }}</button>
                    </div>
                </div>
            </div>
        </div>
        @include('livewire.sign.partials.decline')

    @elseif ($state === 'signed')
        <div class="ss-signcard text-center">
            <i class="mdi mdi-check-decagram ss-big-icon text-success"></i>
            <h1 class="ss-title">{{ __('Thank you, you signed!') }}</h1>
            @if ($envelope->isCompleted())
                <p>{{ __('Everyone has signed “:title”. Download your copy:', ['title' => $envelope->title]) }}</p>
                <a class="btn btn-primary" href="{{ route('sign.download', [$token, 'final']) }}"><i class="mdi mdi-download"></i> {{ __('Signed PDF') }}</a>
                <a class="btn btn-outline-primary" href="{{ route('sign.download', [$token, 'certificate']) }}"><i class="mdi mdi-file-certificate-outline"></i> {{ __('Certificate of Completion') }}</a>
                <p class="ss-hint mt-3">{{ __('Verification:') }} <a href="{{ $envelope->verifyUrl() }}">{{ $envelope->verifyUrl() }}</a></p>
            @else
                <p>{{ __('We will email you the completed document as soon as everyone has signed “:title”.', ['title' => $envelope->title]) }}</p>
            @endif
            <hr>
            <p class="ss-muted small mb-1">{{ __('Need to send your own documents for signature?') }}</p>
            <a href="{{ \App\Support\Seo::url('home') }}" class="btn btn-sm btn-outline-secondary">{{ __('Try TayonSign for free') }}</a>
        </div>

    @elseif ($state === 'declined')
        <div class="ss-signcard text-center">
            <i class="mdi mdi-close-circle-outline ss-big-icon text-danger"></i>
            <h1 class="ss-title">{{ __('This request was declined') }}</h1>
            <p class="ss-muted">{{ __('The sender was told. Nobody can sign this document anymore.') }}</p>
        </div>

    @elseif ($state === 'held')
        <div class="ss-signcard text-center">
            <i class="mdi mdi-timer-sand ss-big-icon"></i>
            <h1 class="ss-title">{{ __('Temporarily unavailable') }}</h1>
            <p class="ss-muted">{{ __('This document is being reviewed by TayonSign. Try again later.') }}</p>
        </div>

    @else
        <div class="ss-signcard text-center">
            <i class="mdi mdi-cancel ss-big-icon"></i>
            <h1 class="ss-title">{{ $envelope->status === 'expired' ? __('This request expired') : __('This request was cancelled') }}</h1>
            <p class="ss-muted">{{ __('Contact :sender if you still need to sign it.', ['sender' => $sender]) }}</p>
        </div>
    @endif
</div>
