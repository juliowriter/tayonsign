<?php

namespace App\Livewire\Concerns;

use App\Support\Turnstile;
use App\Support\HumanCheck;
use Livewire\Attributes\Locked;

/**
 * Bot protection for Livewire forms: Cloudflare Turnstile + two cheap heuristics
 * (a hidden honeypot field, and a minimum time between render and submit).
 * Use <x-bot-protection /> inside the form and call $this->passesBotCheck('action') first thing.
 */
trait ProtectsForm
{
    public string $turnstileToken = '';

    /** honeypot: invisible to people, bots fill it */
    public string $website = '';

    #[Locked]
    public int $renderedAt = 0;

    public function mountProtectsForm(): void
    {
        $this->renderedAt = time();
    }

    protected function passesBotCheck(string $action, string $errorField = 'email'): bool
    {
        $tooFast = $this->renderedAt && (time() - $this->renderedAt) < (app()->runningUnitTests() ? 0 : 2);
        if ($this->website !== '' || $tooFast) {
            HumanCheck::logBlocked($action, $this->website !== '' ? 'honeypot' : 'too_fast');
            $this->addError($errorField, __('Please try again.'));

            return false;
        }
        // One successful check per browser session (HumanCheck::TTL_MINUTES) is enough: no widget, no re-runs.
        if (HumanCheck::isHuman()) {
            return true;
        }
        if (! Turnstile::verify($this->turnstileToken, $action)) {
            $this->turnstileToken = '';
            $this->dispatch('turnstile-reset');
            $this->addError($errorField, __('Please confirm you are human and try again.'));

            return false;
        }
        // the widget disappears on the next render (HumanCheck::required() is now false); do not reset it,
        // a reset makes Cloudflare run the challenge again
        $this->turnstileToken = '';
        HumanCheck::markHuman();

        return true;
    }
}
