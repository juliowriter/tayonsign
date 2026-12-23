<details class="ss-decline">
    <summary>{{ __('Decline to sign, or ask for a paper copy') }}</summary>
    <p class="small mt-2">{{ __('If you prefer paper, or do not want to sign electronically, contact :sender at :email. You can also decline here; the sender will be told and the request will be closed.', ['sender' => $envelope->senderLabel(), 'email' => $envelope->ownerEmail()]) }}</p>
    <form wire:submit="decline">
        <textarea class="form-control form-control-sm mb-2 @error('declineReason') is-invalid @enderror" rows="2" wire:model="declineReason" maxlength="1000" placeholder="{{ __('Reason (sent to the sender)') }}"></textarea>
        @error('declineReason')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
        <button type="submit" class="btn btn-sm btn-outline-danger" wire:confirm="{{ __('Decline to sign? This closes the request for everyone.') }}">{{ __('Decline') }}</button>
    </form>
</details>
