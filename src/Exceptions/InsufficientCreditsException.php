<?php

namespace Geoto\Laravel\Exceptions;

/** 402: credits exhausted (insufficient_balance) or free monthly quota used (free_tier_limit_reached). */
class InsufficientCreditsException extends GeotoException
{
    public function isFreeTierLimit(): bool
    {
        return $this->errorCode === 'free_tier_limit_reached';
    }
}
