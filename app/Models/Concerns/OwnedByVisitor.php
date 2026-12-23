<?php

namespace App\Models\Concerns;

use App\Support\Visitor;
use Illuminate\Database\Eloquent\Builder;

/**
 * Rows owned by either a signed-in user (user_id) or an anonymous browser (guest_token).
 * Models with a `sender_email` column (envelopes) are also owned by a guest who verified that email.
 */
trait OwnedByVisitor
{
    public function scopeOwnedByVisitor(Builder $query): Builder
    {
        $t = $this->getTable();
        if ($id = Visitor::userId()) {
            return $query->where("$t.user_id", $id);
        }
        $email = $this->usesSenderEmailOwnership() ? Visitor::verifiedEmail() : null;

        return $query->whereNull("$t.user_id")->where(function (Builder $q) use ($t, $email) {
            $q->where("$t.guest_token", Visitor::guestToken() ?? '-');
            if ($email) {
                $q->orWhere(fn (Builder $q) => $q->where("$t.sender_email", $email)->whereNotNull("$t.sender_verified_at"));
            }
        });
    }

    public function isOwnedByVisitor(): bool
    {
        if ($id = Visitor::userId()) {
            return (int) $this->user_id === (int) $id;
        }
        if ($this->user_id !== null) {
            return false;
        }
        if ($this->guest_token !== null && Visitor::guestToken() && hash_equals((string) $this->guest_token, (string) Visitor::guestToken())) {
            return true;
        }
        $email = $this->usesSenderEmailOwnership() ? Visitor::verifiedEmail() : null;

        return $email && $this->sender_verified_at && hash_equals(mb_strtolower((string) $this->sender_email), $email);
    }

    public function fillOwner(): static
    {
        $this->user_id = Visitor::userId();
        $this->guest_token = Visitor::userId() ? null : Visitor::guestToken();

        return $this;
    }

    protected function usesSenderEmailOwnership(): bool
    {
        return property_exists($this, 'senderEmailOwnership') && $this->senderEmailOwnership;
    }
}
