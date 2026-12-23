<div class="ss-editor-wrap">
    @include('partials.pdf-assets')

    <header class="ss-page-head">
        <div>
            <a href="{{ route('envelopes.index') }}" class="ss-muted small"><i class="mdi mdi-arrow-left"></i> {{ __('My documents') }}</a>
            <h1 class="ss-title mb-0">{{ $envelope->title }}</h1>
            <span class="badge badge-{{ $envelope->statusClass() }}">{{ $envelope->statusLabel() }}</span>
            @if (! auth()->check())
                <span class="ss-muted small ml-2"><i class="mdi mdi-information-outline"></i> {{ __('Drafts are kept for :d days without activity.', ['d' => config('simplesign.retention.draft_days')]) }}</span>
            @endif
        </div>
        <div class="d-flex" style="gap:.5rem">
            <button type="button" class="btn btn-sm btn-link text-danger" wire:click="discard" wire:confirm="{{ __('Delete this draft? This cannot be undone.') }}"><i class="mdi mdi-delete-outline"></i> {{ __('Delete draft') }}</button>
        </div>
    </header>

    @include('partials.steps-nav', ['step' => $step])

    {{-- ================================================================== documents --}}
    @if ($step === 'documents')
        <div class="ss-card">
            <h2 class="ss-card-title"><i class="mdi mdi-file-pdf-box text-primary"></i> {{ __('Documents') }}</h2>
            <p class="ss-muted">{{ __('Signers receive the documents in this order, as one envelope.') }}</p>
            <ul class="ss-doclist">
                @foreach ($envelope->documents as $d)
                    <li wire:key="doc-{{ $d->uuid }}">
                        <i class="mdi mdi-file-pdf-box"></i>
                        <div class="ss-doclist-name">{{ $d->name }} <span class="ss-muted">· {{ trans_choice(':n page|:n pages', $d->pages, ['n' => $d->pages]) }}</span></div>
                        <div class="ss-doclist-actions">
                            <button type="button" class="btn btn-sm btn-link" wire:click="moveDocument('{{ $d->uuid }}', -1)" @disabled($loop->first) title="{{ __('Move up') }}"><i class="mdi mdi-arrow-up"></i></button>
                            <button type="button" class="btn btn-sm btn-link" wire:click="moveDocument('{{ $d->uuid }}', 1)" @disabled($loop->last) title="{{ __('Move down') }}"><i class="mdi mdi-arrow-down"></i></button>
                            <a class="btn btn-sm btn-link" href="{{ route('envelopes.document', [$envelope, $d->uuid]) }}" target="_blank" title="{{ __('Open') }}"><i class="mdi mdi-open-in-new"></i></a>
                            <button type="button" class="btn btn-sm btn-link text-danger" wire:click="removeDocument('{{ $d->uuid }}')" wire:confirm="{{ __('Remove this document and its fields?') }}" title="{{ __('Remove') }}"><i class="mdi mdi-close"></i></button>
                        </div>
                    </li>
                @endforeach
            </ul>
            @if ($envelope->documents->count() < config('simplesign.uploads.max_documents'))
                <div x-data="ssUploader({ url: @js(route('envelopes.documents.add', $envelope)), maxBytes: {{ config('simplesign.uploads.max_mb') * 1048576 }},
                        texts: { type: @js(__('Only PDF files can be uploaded.')), size: @js(__('The file is larger than :n MB.', ['n' => config('simplesign.uploads.max_mb')])), failed: @js(__('The upload failed. Try again.')), slow: @js(__('Too many uploads. Wait a minute and try again.')) },
                        onDone: () => $wire.$refresh() })">
                    <label class="ss-drop ss-drop--compact" :class="{ 'is-over': over }" x-on:dragenter.prevent="over = true" x-on:dragover.prevent="over = true" x-on:dragleave.prevent="over = false" x-on:drop.prevent="over = false; addFiles($event.dataTransfer.files)">
                        <input type="file" class="d-none" accept="application/pdf,.pdf" multiple x-on:change="addFiles($event.target.files); $event.target.value = ''">
                        <i class="mdi mdi-cloud-upload-outline"></i> <strong>{{ __('Add another PDF') }}</strong>
                        <span class="ss-hint">{{ __('Up to :n documents, :mb MB each.', ['n' => config('simplesign.uploads.max_documents'), 'mb' => config('simplesign.uploads.max_mb')]) }}</span>
                    </label>
                    @include('partials.upload-progress')
                </div>
            @endif
            @if (auth()->check() && config('services.tayon.sign_enabled'))
                <div class="mt-2"><button type="button" class="btn btn-sm btn-outline-primary" x-on:click="Livewire.dispatch('tayon-open', { mode: 'files', envelope: @js($envelope->uuid) })"><i class="mdi mdi-cloud-download-outline"></i> {{ __('Import a PDF from Tayon CRM') }}</button></div>
            @endif
            <div class="ss-step-foot"><span></span><button type="button" class="btn btn-primary" wire:click="goTo('recipients')">{{ __('Next: recipients') }} <i class="mdi mdi-arrow-right"></i></button></div>
        </div>
    @endif

    {{-- ================================================================== recipients --}}
    @if ($step === 'recipients')
        <div class="ss-card">
            <div class="d-flex justify-content-between flex-wrap align-items-center mb-2" style="gap:.5rem">
                <h2 class="ss-card-title mb-0"><i class="mdi mdi-account-multiple-plus-outline text-primary"></i> {{ __('Who needs to sign?') }}</h2>
                <div class="ss-seg" role="radiogroup" aria-label="{{ __('Signing order') }}">
                    <label class="{{ $routing === 'parallel' ? 'is-active' : '' }}"><input type="radio" class="d-none" wire:model.live="routing" value="parallel"><i class="mdi mdi-account-group-outline"></i> {{ __('All at once') }}</label>
                    <label class="{{ $routing === 'sequential' ? 'is-active' : '' }}"><input type="radio" class="d-none" wire:model.live="routing" value="sequential"><i class="mdi mdi-format-list-numbered"></i> {{ __('In order') }}</label>
                </div>
            </div>
            <p class="ss-muted small">{{ $routing === 'sequential' ? __('Each signer is emailed after the previous one signs.') : __('Everyone is emailed at the same time and can sign in any order.') }}</p>
            @error('recipients')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror

            <div class="ss-recipients">
                @foreach ($recipients as $i => $r)
                    <div class="ss-recipient" wire:key="rcp-{{ $r['uuid'] ?? 'new'.$i }}" style="--c: {{ \App\Models\Recipient::COLORS[$r['color'] % 8] }}">
                        <div class="ss-recipient-order">
                            @if ($r['role'] === 'signer' && $routing === 'sequential')<span>{{ $r['order'] }}</span>@else<i class="mdi {{ $r['role'] === 'cc' ? 'mdi-email-outline' : 'mdi-draw' }}"></i>@endif
                            <div class="ss-recipient-move">
                                <button type="button" wire:click="moveRecipient({{ $i }}, -1)" @disabled($loop->first) aria-label="{{ __('Move up') }}"><i class="mdi mdi-chevron-up"></i></button>
                                <button type="button" wire:click="moveRecipient({{ $i }}, 1)" @disabled($loop->last) aria-label="{{ __('Move down') }}"><i class="mdi mdi-chevron-down"></i></button>
                            </div>
                        </div>
                        <div class="ss-recipient-body">
                            @if (! empty($r['template_role']))<div class="ss-recipient-role"><i class="mdi mdi-tag-outline"></i> {{ $r['template_role'] }}</div>@endif
                            <div class="form-row">
                                <div class="col-md-4 mb-2">
                                    <input type="text" class="form-control form-control-sm @error("recipients.$i.name") is-invalid @enderror" wire:model.blur="recipients.{{ $i }}.name" placeholder="{{ __('Full name') }}" maxlength="120" autocomplete="off">
                                    @error("recipients.$i.name")<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-4 mb-2">
                                    <input type="email" class="form-control form-control-sm @error("recipients.$i.email") is-invalid @enderror" wire:model.blur="recipients.{{ $i }}.email" placeholder="{{ __('Email') }}" maxlength="190" autocomplete="off">
                                    @error("recipients.$i.email")<div class="invalid-feedback d-block">{{ $message }}
                                        @if (! empty($r['suggestion']))<a href="#" wire:click.prevent="useSuggestion({{ $i }})">{{ __('Use :s', ['s' => $r['suggestion']]) }}</a>@endif
                                    </div>@enderror
                                </div>
                                <div class="col-md-4 mb-2">
                                    <input type="text" class="form-control form-control-sm" wire:model.blur="recipients.{{ $i }}.company" placeholder="{{ __('Company (optional)') }}" maxlength="120">
                                </div>
                            </div>
                            <div class="ss-recipient-opts">
                                <select class="custom-select custom-select-sm" wire:model.live="recipients.{{ $i }}.role" aria-label="{{ __('Role') }}">
                                    <option value="signer">{{ __('Needs to sign') }}</option>
                                    <option value="cc">{{ __('Gets a copy') }}</option>
                                </select>
                                @if ($r['role'] === 'signer')
                                    <select class="custom-select custom-select-sm" wire:model="recipients.{{ $i }}.auth" aria-label="{{ __('Identity check') }}">
                                        <option value="link">{{ __('Email link') }}</option>
                                        <option value="email_otp">{{ __('Email link + access code') }}</option>
                                    </select>
                                @endif
                                @if ($r['tayon'])<span class="badge badge-soft-primary"><i class="mdi mdi-account-box-outline"></i> Tayon CRM</span>@endif
                                <button type="button" class="btn btn-sm btn-link text-danger ml-auto" wire:click="removeRecipient({{ $i }})" title="{{ __('Remove') }}"><i class="mdi mdi-close"></i></button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="d-flex flex-wrap mt-2" style="gap:.5rem">
                <button type="button" class="btn btn-sm btn-outline-primary" wire:click="addRecipient('signer')"><i class="mdi mdi-plus"></i> {{ __('Add signer') }}</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="addRecipient('cc')"><i class="mdi mdi-email-plus-outline"></i> {{ __('Add copy recipient') }}</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="addMe"><i class="mdi mdi-account-check-outline"></i> {{ __('I am signing too') }}</button>
                @if (config('services.tayon.sign_enabled'))
                    <button type="button" class="btn btn-sm btn-outline-primary" x-on:click="Livewire.dispatch('tayon-open', { mode: 'contacts', envelope: @js($envelope->uuid) })"><i class="mdi mdi-account-box-outline"></i> {{ __('From Tayon CRM') }}</button>
                @endif
            </div>
            <p class="ss-hint mt-2 mb-0"><i class="mdi mdi-shield-check-outline"></i> {{ __('Addresses are checked for typos and temporary email services before anything is sent.') }}</p>
            <div class="ss-step-foot">
                <button type="button" class="btn btn-link" wire:click="goTo('documents')"><i class="mdi mdi-arrow-left"></i> {{ __('Documents') }}</button>
                <button type="button" class="btn btn-primary" wire:click="saveRecipients" wire:loading.attr="disabled">{{ __('Next: place fields') }} <i class="mdi mdi-arrow-right"></i></button>
            </div>
        </div>
    @endif

    {{-- ================================================================== fields --}}
    @if ($step === 'fields')
        @php
            $signerData = $signers->map(fn ($s) => ['uuid' => $s->uuid, 'name' => $s->name ?: ($s->template_role ?: $s->email), 'color' => $s->colorHex()])->values();
            $types = ['signature', 'initials', 'date', 'name', 'text', 'checkbox', 'email', 'company', 'dropdown', 'radio'];
        @endphp
        @if ($signers->isEmpty())
            <div class="alert alert-warning">{{ __('Add at least one signer.') }} <a href="#" wire:click.prevent="goTo('recipients')">{{ __('Recipients') }}</a></div>
        @else
            <div class="ss-fieldeditor" wire:ignore x-data="ssEditor({ docs: @js($docs), signers: @js($signerData), fields: @js($fieldsJson),
                    texts: { option: @js(__('Option')) } })">
                <aside class="ss-fe-side">
                    <div class="ss-fe-block">
                        <div class="ss-fe-label">{{ __('Fields for') }}</div>
                        <template x-for="s in signers" :key="s.uuid">
                            <button type="button" class="ss-fe-signer" :class="{ 'is-active': current === s.uuid }" :style="'--c:' + s.color" x-on:click="current = s.uuid">
                                <span class="ss-dot"></span><span class="ss-fe-signer-name" x-text="s.name"></span><span class="ss-fe-count" x-text="countFor(s.uuid)"></span>
                            </button>
                        </template>
                    </div>
                    <div class="ss-fe-block">
                        <div class="ss-fe-label">{{ __('Click a field, then click on the page') }}</div>
                        <div class="ss-fe-palette">
                            @foreach ($types as $t)
                                <button type="button" class="ss-fe-tool" :class="{ 'is-active': placing === '{{ $t }}' }" x-on:click="startPlacing('{{ $t }}')">
                                    <i class="mdi {{ \App\Models\Field::typeIcon($t) }}"></i> {{ \App\Models\Field::typeLabel($t) }}
                                </button>
                            @endforeach
                        </div>
                        <p class="ss-hint mt-2 mb-0">{{ __('Tip: hold Shift to place several. Drag to move, use the corner to resize, Delete to remove.') }}</p>
                    </div>
                    <div class="ss-fe-block" x-show="sel()" x-cloak>
                        <template x-if="sel()">
                            <div>
                                <div class="ss-fe-label">{{ __('Selected field') }}</div>
                                <select class="custom-select custom-select-sm mb-2" x-model="sel().recipient" x-on:change="changed()">
                                    <template x-for="s in signers" :key="s.uuid"><option :value="s.uuid" x-text="s.name" :selected="s.uuid === sel().recipient"></option></template>
                                </select>
                                <template x-if="['text','dropdown','radio','checkbox','company'].includes(sel().type)">
                                    <input type="text" class="form-control form-control-sm mb-2" x-model="sel().label" x-on:input="changed()" maxlength="120" placeholder="{{ __('Label shown to the signer') }}">
                                </template>
                                <template x-if="!['date','name','email'].includes(sel().type)">
                                    <label class="custom-control custom-checkbox mb-2">
                                        <input type="checkbox" class="custom-control-input" :id="'req-' + sel().uuid" x-model="sel().required" x-on:change="changed()">
                                        <span class="custom-control-label" :for="'req-' + sel().uuid">{{ __('Required') }}</span>
                                    </label>
                                </template>
                                <template x-if="['dropdown','radio'].includes(sel().type)">
                                    <div class="mb-2">
                                        <div class="ss-fe-label">{{ __('Choices') }}</div>
                                        <template x-for="(c, i) in sel().options.choices" :key="i">
                                            <div class="input-group input-group-sm mb-1">
                                                <input type="text" class="form-control" x-model="sel().options.choices[i]" x-on:input="changed()" maxlength="80">
                                                <div class="input-group-append"><button type="button" class="btn btn-outline-secondary" x-on:click="removeChoice(sel(), i)"><i class="mdi mdi-close"></i></button></div>
                                            </div>
                                        </template>
                                        <button type="button" class="btn btn-sm btn-link px-0" x-on:click="addChoice(sel())"><i class="mdi mdi-plus"></i> {{ __('Add choice') }}</button>
                                    </div>
                                </template>
                                <div class="d-flex" style="gap:.4rem">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" x-on:click="duplicate(sel().uuid)"><i class="mdi mdi-content-copy"></i> {{ __('Duplicate') }}</button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" x-on:click="remove(sel().uuid)"><i class="mdi mdi-delete-outline"></i> {{ __('Remove') }}</button>
                                </div>
                            </div>
                        </template>
                    </div>
                    <div class="ss-fe-status">
                        <span x-show="saving"><i class="mdi mdi-loading mdi-spin"></i> {{ __('Saving…') }}</span>
                        <span x-show="!saving && savedAt" x-cloak><i class="mdi mdi-check"></i> {{ __('All changes saved') }}</span>
                    </div>
                </aside>

                <div class="ss-fe-pages" x-ref="pages" :class="{ 'is-placing': placing }">
                    <template x-for="d in docs" :key="d.uuid">
                        <section class="ss-docpages">
                            <div class="ss-docpages-name"><i class="mdi mdi-file-pdf-box"></i> <span x-text="d.name"></span></div>
                            <template x-for="p in d.pages" :key="d.uuid + p">
                                <div class="ss-page" :style="'aspect-ratio:' + d.sizes[p - 1][0] + '/' + d.sizes[p - 1][1]" x-on:click.self="pageClick($event, d.uuid, p, d.sizes[p - 1])">
                                    <canvas :data-url="d.url" :data-ss-page="p" x-on:click="pageClick($event, d.uuid, p, d.sizes[p - 1])"></canvas>
                                    <template x-for="f in pageFields(d.uuid, p)" :key="f.uuid">
                                        <div class="ss-field" :class="['ss-field--' + f.type, selected === f.uuid ? 'is-selected' : '']" :style="style(f)"
                                             x-on:pointerdown="dragStart($event, f, 'move')" x-on:click.stop="selected = f.uuid">
                                            <span class="ss-field-label"><span x-text="f.label || @js(collect(\App\Models\Field::TYPES)->mapWithKeys(fn ($t) => [$t => \App\Models\Field::typeLabel($t)]))[f.type]"></span><span x-show="f.required && !['date','name','email'].includes(f.type)">*</span></span>
                                            <span class="ss-field-handle" x-on:pointerdown="dragStart($event, f, 'resize')"></span>
                                        </div>
                                    </template>
                                    <div class="ss-page-num" x-text="p + ' / ' + d.pages"></div>
                                </div>
                            </template>
                        </section>
                    </template>
                </div>
            </div>
            <div class="ss-step-foot">
                <button type="button" class="btn btn-link" wire:click="goTo('recipients')"><i class="mdi mdi-arrow-left"></i> {{ __('Recipients') }}</button>
                <button type="button" class="btn btn-primary" wire:click="goTo('send')">{{ __('Next: review & send') }} <i class="mdi mdi-arrow-right"></i></button>
            </div>
        @endif
    @endif

    {{-- ================================================================== send --}}
    @if ($step === 'send')
        <div class="row">
            <div class="col-lg-7">
                <div class="ss-card">
                    <h2 class="ss-card-title"><i class="mdi mdi-email-edit-outline text-primary"></i> {{ __('Message') }}</h2>
                    <div class="form-group">
                        <label class="ss-label" for="title">{{ __('Document name (email subject)') }}</label>
                        <input id="title" type="text" class="form-control @error('title') is-invalid @enderror" wire:model.blur="title" maxlength="190">
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label class="ss-label" for="message">{{ __('Message to recipients (optional)') }}</label>
                        <textarea id="message" rows="4" class="form-control @error('message') is-invalid @enderror" wire:model.blur="message" maxlength="5000" placeholder="{{ __('Hi, please review and sign. Thanks!') }}"></textarea>
                        @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-row">
                        <div class="col-sm-6 form-group">
                            <label class="ss-label" for="exp">{{ __('Expires after (days)') }}</label>
                            <input id="exp" type="number" min="1" max="{{ config('simplesign.envelope.max_expiry_days') }}" class="form-control @error('expiryDays') is-invalid @enderror" wire:model.blur="expiryDays">
                            @error('expiryDays')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-sm-6 form-group">
                            <label class="ss-label">{{ __('Reminders') }}</label>
                            <label class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="rem" wire:model.live="reminders">
                                <span class="custom-control-label" for="rem">{{ __('Email signers who have not signed') }}</span>
                            </label>
                            @if ($reminders)
                                <div class="ss-hint">{{ __('First after') }} <input type="number" min="1" max="30" class="form-control form-control-sm d-inline-block @error('reminderFirst') is-invalid @enderror" style="width:4.2rem" wire:model.blur="reminderFirst"> {{ __('days, then every') }} <input type="number" min="1" max="30" class="form-control form-control-sm d-inline-block @error('reminderEvery') is-invalid @enderror" style="width:4.2rem" wire:model.blur="reminderEvery"> {{ __('days (up to :n).', ['n' => config('simplesign.envelope.reminder_max')]) }}</div>
                                @error('reminderFirst')<div class="text-danger small">{{ $message }}</div>@enderror
                                @error('reminderEvery')<div class="text-danger small">{{ $message }}</div>@enderror
                            @endif
                        </div>
                    </div>
                    @auth
                        @if ($tayonConnected && config('services.tayon.sign_enabled'))
                            <label class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="tayon" wire:model="useTayon">
                                <span class="custom-control-label" for="tayon">{{ __('When completed, save the signed PDF and certificate to the signers’ contacts in Tayon CRM') }}</span>
                            </label>
                        @endif
                    @endauth
                </div>

                <div class="ss-card">
                    <h2 class="ss-card-title"><i class="mdi mdi-account-outline text-primary"></i> {{ __('From') }}</h2>
                    <div class="form-group">
                        <label class="ss-label" for="sname">{{ __('Your name (shown to recipients)') }}</label>
                        <input id="sname" type="text" class="form-control @error('senderName') is-invalid @enderror" wire:model.blur="senderName" maxlength="120">
                        @error('senderName')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    @if ($verified)
                        <div class="ss-verified"><i class="mdi mdi-check-decagram text-success"></i> {{ $envelope->sender_email }}
                            @guest<button type="button" class="btn btn-sm btn-link" wire:click="changeSenderEmail">{{ __('Change') }}</button>@endguest
                        </div>
                    @else
                        <form wire:submit="{{ $codeSent ? 'verifySenderCode' : 'requestSenderCode' }}">
                            <label class="ss-label" for="semail">{{ __('Your email') }}</label>
                            <div class="input-group">
                                <input id="semail" type="email" class="form-control @error('senderEmail') is-invalid @enderror" wire:model="senderEmail" maxlength="190" @readonly($codeSent) autocomplete="email" required>
                                @if (! $codeSent)
                                    <div class="input-group-append"><button type="submit" class="btn btn-primary" wire:loading.attr="disabled">{{ __('Send code') }}</button></div>
                                @endif
                                @error('senderEmail')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            @if (! $codeSent)
                                <x-bot-protection action="sender_code" />
                                <p class="ss-hint mt-1">{{ __('We email you a 6-digit code to confirm the address. No account needed. Signers will see this email and can reply to it.') }}</p>
                            @else
                                <div class="input-group mt-2" style="max-width:320px">
                                    <input type="text" inputmode="numeric" maxlength="6" class="form-control @error('senderCode') is-invalid @enderror" wire:model="senderCode" placeholder="123456" autocomplete="one-time-code" autofocus>
                                    <div class="input-group-append"><button type="submit" class="btn btn-primary">{{ __('Confirm') }}</button></div>
                                    @error('senderCode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <button type="button" class="btn btn-sm btn-link px-0" wire:click="$set('codeSent', false)">{{ __('Use another email or resend') }}</button>
                            @endif
                        </form>
                    @endif
                </div>
            </div>

            <div class="col-lg-5">
                <div class="ss-card">
                    <h2 class="ss-card-title"><i class="mdi mdi-clipboard-check-outline text-primary"></i> {{ __('Summary') }}</h2>
                    <ul class="ss-summary">
                        <li><i class="mdi mdi-file-pdf-box"></i> {{ trans_choice(':n document|:n documents', $envelope->documents->count(), ['n' => $envelope->documents->count()]) }}, {{ trans_choice(':n page|:n pages', $envelope->documents->sum('pages'), ['n' => $envelope->documents->sum('pages')]) }}</li>
                        <li><i class="mdi mdi-draw"></i> {{ trans_choice(':n field|:n fields', $envelope->fields->count(), ['n' => $envelope->fields->count()]) }}</li>
                        <li><i class="mdi {{ $envelope->routing === 'parallel' ? 'mdi-account-group-outline' : 'mdi-format-list-numbered' }}"></i> {{ $envelope->routing === 'parallel' ? __('All at once') : __('In order') }}</li>
                    </ul>
                    <ol class="ss-summary-recipients">
                        @foreach ($envelope->recipients as $r)
                            <li style="--c: {{ $r->colorHex() }}"><span class="ss-dot"></span> <strong>{{ $r->name ?: $r->template_role }}</strong> <span class="ss-muted">{{ $r->email }}</span>
                                <span class="badge badge-light">{{ $r->role === 'cc' ? __('Copy') : __('Signer') }}{{ $r->auth === 'email_otp' ? ' · '.__('code') : '' }}</span></li>
                        @endforeach
                    </ol>
                    @if ($problems)
                        <div class="alert alert-warning py-2"><ul class="mb-0 pl-3">@foreach ($problems as $p)<li>{{ $p }}</li>@endforeach</ul></div>
                    @endif
                    @error('send')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror
                    @foreach ($errors->get('send') as $m) @if (! $loop->first)<div class="alert alert-danger py-2">{{ $m }}</div>@endif @endforeach

                    <div class="alert alert-warning ss-spam-tip py-2"><i class="mdi mdi-email-alert-outline"></i>
                        {{ __('Let your signers know the request is coming and ask them to check their spam or junk folder. Emails come from :from.', ['from' => config('services.rexset.from')]) }}</div>
                    <form wire:submit="send">
                        {{-- a guest passes the check when confirming the email; only show it here if they somehow have not --}}
                        @if (! auth()->check() && $verified)<x-bot-protection action="send" />@endif
                        <p class="ss-hint">{{ __('By sending, you confirm you have the right to send this document and that the recipients expect it. TayonSign records every step in an audit trail.') }}
                            <a href="{{ \App\Support\Seo::url('terms') }}" target="_blank">{{ __('Service Terms') }}</a></p>
                        <div class="d-flex flex-wrap" style="gap:.5rem">
                            <button type="submit" class="btn btn-primary btn-lg" wire:loading.attr="disabled" @disabled($problems)><i class="mdi mdi-send"></i> {{ __('Send for signature') }}</button>
                            <button type="button" class="btn btn-outline-secondary" wire:click="saveDraft">{{ __('Save draft') }}</button>
                        </div>
                    </form>
                    <p class="ss-hint mt-3 mb-0"><i class="mdi mdi-scale-balance"></i> {{ trans('marketing.common.disclaimer') }}</p>
                </div>
                @auth
                    <div class="ss-card">
                        <h2 class="ss-card-title"><i class="mdi mdi-content-save-outline text-primary"></i> {{ __('Save as template') }}</h2>
                        <p class="ss-hint">{{ __('Reuse these documents, roles and fields next time. Names and emails are not saved.') }}</p>
                        <form wire:submit="saveAsTemplate" class="input-group">
                            <input type="text" class="form-control @error('templateName') is-invalid @enderror" wire:model="templateName" maxlength="190">
                            <div class="input-group-append"><button class="btn btn-outline-primary" type="submit">{{ __('Save') }}</button></div>
                            @error('templateName')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </form>
                    </div>
                @endauth
            </div>
        </div>
        <div class="ss-step-foot"><button type="button" class="btn btn-link" wire:click="goTo('fields')"><i class="mdi mdi-arrow-left"></i> {{ __('Fields') }}</button><span></span></div>
    @endif

    @if (config('services.tayon.sign_enabled'))<livewire:tayon-panel />@endif
</div>
