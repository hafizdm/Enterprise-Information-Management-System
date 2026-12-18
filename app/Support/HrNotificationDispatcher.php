<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Notifications\Notification as BaseNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

class HrNotificationDispatcher
{
    /**
     * Dispatch a notification to a User with explicit missing-recipient and error logging.
     *
     * @param  array<string, mixed>  $context
     */
    public static function sendToUser(
        ?User $user,
        BaseNotification $notification,
        array $context = [],
        bool $swallowException = false
    ): bool {
        if (!$user) {
            Log::warning('Notification skipped: target User record is missing.', array_merge($context, [
                'notification' => get_class($notification),
            ]));

            return false;
        }

        $email = $user->routeNotificationForMail($notification);
        if (!is_string($email) || trim($email) === '') {
            Log::warning('Notification skipped: target User has no routable email address.', array_merge($context, [
                'notification' => get_class($notification),
                'recipient_user_id' => $user->id,
                'employee_id' => $user->employee_id,
            ]));

            return false;
        }

        try {
            $user->notify($notification);

            return true;
        } catch (Throwable $e) {
            Log::error('Notification dispatch failed.', array_merge($context, [
                'notification' => get_class($notification),
                'recipient_user_id' => $user->id,
                'exception' => get_class($e),
                'message' => Str::limit($e->getMessage(), 300),
            ]));

            if ($swallowException) {
                report($e);

                return false;
            }

            throw $e;
        }
    }

    /**
     * Dispatch a notification directly to an email address with explicit logging.
     *
     * @param  array<string, mixed>  $context
     */
    public static function sendToEmail(
        ?string $email,
        BaseNotification $notification,
        array $context = []
    ): bool {
        $trimmed = is_string($email) ? trim($email) : '';
        if ($trimmed === '') {
            Log::warning('Notification skipped: target email address is empty.', array_merge($context, [
                'notification' => get_class($notification),
            ]));

            return false;
        }

        try {
            Notification::route('mail', $trimmed)->notify($notification);

            return true;
        } catch (Throwable $e) {
            Log::error('Notification dispatch to email failed.', array_merge($context, [
                'notification' => get_class($notification),
                'exception' => get_class($e),
                'message' => Str::limit($e->getMessage(), 300),
            ]));

            throw $e;
        }
    }
}
