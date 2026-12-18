<?php

namespace App\Notifications\Concerns;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

trait LogsNotificationFailure
{
    /**
     * Record structured failure details when a queued notification exhausts its retries.
     */
    public function failed(Throwable $exception): void
    {
        $sanitizedMessage = preg_replace(
            '/(Bearer\s+[A-Za-z0-9\-._~+\/]+=*|client_secret=[^\s&"\']+|access_token=[^\s&"\']+|password=[^\s&"\']+)/i',
            '[REDACTED]',
            $exception->getMessage()
        ) ?? $exception->getMessage();

        Log::error('Queued notification failed permanently.', [
            'notification' => static::class,
            'exception' => get_class($exception),
            'message' => Str::limit(trim($sanitizedMessage), 450, '...'),
        ]);
    }
}
