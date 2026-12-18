<?php

namespace App\Services\Notification\Exceptions;

use RuntimeException;

class DuplicateDeliveryRequestException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $deliveryRequestKey,
        public readonly ?int $existingDeliveryLogId = null
    ) {
        parent::__construct($message);
    }
}
