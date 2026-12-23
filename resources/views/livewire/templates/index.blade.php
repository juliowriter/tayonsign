<div>
    <header class="ss-page-head">
        <div>
            <h1 class="ss-title mb-0">{{ __('Templates') }}</h1>
            <p class="ss-subtitle mb-0">{{ __('Documents you send often, with their roles and fields ready.') }}</p>
        </div>
    </header>
    <div class="ss-card ss-muted small"><i class="mdi mdi-information-outline"></i> {{ __('To create a template, prepare a document as usual (upload, recipients, fields) and choose “Save as template” in the last step, or from any sent document.') }}</div>
    @if ($templates->isEmpty())
        <div class="ss-empty"><i class="mdi mdi-content-save-outline"></i><p>{{ __('No templates yet.') }}</p><a class="btn btn-primary" href="{{ \App\Support\Seo::url('home') }}">{{ __('Upload a PDF') }}</a></div>
    @else
        <div class="ss-grid">
            @foreach ($templates as $t)
                <div class="ss-card ss-tpl" wire:key="tpl-{{ $t->uuid }}">
                    @if ($renaming === $t->id)
                        <form wire:submit="rename('{{ $t->uuid }}')" class="input-group input-group-sm mb-2">
                            <input type="text" class="form-control @error('name') is-invalid @enderror" wire:model="name" maxlength="190" autofocus>
                            <div class="input-group-append"><button class="btn btn-primary" type="submit">{{ __('Save') }}</button></div>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </form>
                    @else
                        <h3 class="ss-card-title"><i class="mdi mdi-file-document-outline text-primary"></i> {{ $t->name }}</h3>
                    @endif
                    <p class="ss-muted small mb-2">{{ trans_choice(':n document|:n documents', count($t->documents), ['n' => count($t->documents)]) }} · {{ trans_choice(':n role|:n roles', count($t->roles), ['n' => count($t->roles)]) }} · {{ trans_choice(':n field|:n fields', count($t->fields), ['n' => count($t->fields)]) }} · {{ trans_choice('used :n time|used :n times', $t->uses, ['n' => $t->uses]) }}</p>
                    <div class="ss-roles">@foreach ($t->roles as $r)<span class="badge badge-light"><span class="ss-dot" style="--c: {{ \App\Models\Recipient::COLORS[($r['color'] ?? 0) % 8] }}"></span> {{ $r['name'] }}</span>@endforeach</div>
                    <div class="d-flex flex-wrap mt-3" style="gap:.4rem">
                        <button type="button" class="btn btn-sm btn-primary" wire:click="useTemplate('{{ $t->uuid }}')" wire:loading.attr="disabled"><i class="mdi mdi-send"></i> {{ __('Use') }}</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="startRename('{{ $t->uuid }}')">{{ __('Rename') }}</button>
                        <button type="button" class="btn btn-sm btn-link text-danger" wire:click="delete('{{ $t->uuid }}')" wire:confirm="{{ __('Delete this template? Documents already sent are not affected.') }}">{{ __('Delete') }}</button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
