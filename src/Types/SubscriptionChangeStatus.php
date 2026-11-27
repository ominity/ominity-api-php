<?php

namespace Ominity\Api\Types;

class SubscriptionChangeStatus
{
    public const QUOTED = 'quoted';
    public const PENDING = 'pending';
    public const AWAITING_PAYMENT = 'awaiting_payment';
    public const APPLIED = 'applied';
    public const CANCELLED = 'cancelled';
    public const EXPIRED = 'expired';
    public const FAILED = 'failed';
}
