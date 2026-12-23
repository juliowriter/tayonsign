<?php

namespace App\Services\Tayon;

/**
 * Tayon's email validator (/api/validate-email):
 * typo domains (did-you-mean), disposable/temporary domains, syntax, MX, known-bad cache, SMTP check.
 */
interface EmailValidator
{
    /** @return array{result: 'valid'|'bad', reason: ?string, suggestion: ?string, fail_open: bool} */
    public function check(string $email): array;
}
