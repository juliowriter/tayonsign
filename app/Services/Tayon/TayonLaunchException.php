<?php

namespace App\Services\Tayon;

use RuntimeException;

/** A failed launch code exchange. `kind`: unauthorized (our secret is wrong), not_found, rate_limited, unavailable. */
class TayonLaunchException extends RuntimeException
{
    public function __construct(public readonly string $kind)
    {
        parent::__construct('Tayon launch exchange failed: '.$kind);
    }
}
