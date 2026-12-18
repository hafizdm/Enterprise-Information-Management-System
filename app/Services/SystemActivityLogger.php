<?php

namespace App\Services;

use App\Models\SystemActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class SystemActivityLogger
{
    public const ACTION_LOGIN = 'LOGIN';
    public const ACTION_LOGOUT = 'LOGOUT';
    public const ACTION_LOGIN_FAILED = 'LOGIN_FAILED';
    public const ACTION_CREATE = 'CREATE';
    public const ACTION_UPDATE = 'UPDATE';
    public const ACTION_DELETE = 'DELETE';
    public const ACTION_SUBMIT = 'SUBMIT';
    public const ACTION_CANCEL = 'CANCEL';
    public const ACTION_APPROVE = 'APPROVE';
    public const ACTION_REJECT = 'REJECT';
    public const ACTION_RETURN = 'RETURN';
    public const ACTION_SEND_NOTIFICATION = 'SEND_NOTIFICATION';
    public const ACTION_NOTIFICATION_FAILED = 'NOTIFICATION_FAILED';
    public const ACTION_CONFIGURATION_UPDATED = 'CONFIGURATION_UPDATED';

    public const STATUS_SUCCESS = 'success';
    public const STATUS_FAILED = 'failed';
    public const STATUS_WARNING = 'warning';

    public const STANDARD_ACTIONS = [
        self::ACTION_LOGIN,
        self::ACTION_LOGOUT,
        self::ACTION_LOGIN_FAILED,
        self::ACTION_CREATE,
        self::ACTION_UPDATE,
        self::ACTION_DELETE,
        self::ACTION_SUBMIT,
        self::ACTION_CANCEL,
        self::ACTION_APPROVE,
        self::ACTION_REJECT,
        self::ACTION_RETURN,
        self::ACTION_SEND_NOTIFICATION,
        self::ACTION_NOTIFICATION_FAILED,
        self::ACTION_CONFIGURATION_UPDATED,
    ];

    /**
     * Sensitive key fragments that must ALWAYS be redacted recursively before persistence.
     *
     * @var array<int, string>
     */
    protected const SENSITIVE_KEY_FRAGMENTS = [
        'password',
        'passphrase',
        'remember_token',
        '_token',
        'csrf_token',
        'access_token',
        'refresh_token',
        'id_token',
        'token',
        'secret',
        'api_key',
        'apikey',
        'authorization',
        'cookie',
        'set-cookie',
        'private_key',
        'credential',
        'otp',
    ];

    /**
     * Record a system activity log entry safely without breaking non-critical business flows.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function log(array $attributes): ?SystemActivityLog
    {
        try {
            return $this->persist($attributes);
        } catch (Throwable $e) {
            Log::error('SystemActivityLogger failed to persist activity log', [
                'module' => $attributes['module'] ?? null,
                'feature' => $attributes['feature'] ?? null,
                'action' => $attributes['action'] ?? null,
                'error' => $this->sanitizeString($e->getMessage()),
            ]);

            return null;
        }
    }

    /**
     * Record an activity log entry inside an existing transaction (propagates exceptions on failure).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function logStrict(array $attributes): SystemActivityLog
    {
        return $this->persist($attributes);
    }

    /**
     * Convenience helper for authentication events.
     *
     * @param  array<string, mixed>  $properties
     */
    public function logAuth(
        string $action,
        string $status,
        string $description,
        ?User $actor = null,
        array $properties = [],
        ?Request $request = null
    ): ?SystemActivityLog {
        return $this->log([
            'user' => $actor,
            'module' => 'Authentication',
            'feature' => 'Session',
            'action' => $action,
            'description' => $description,
            'subject_type' => $actor ? User::class : null,
            'subject_id' => $actor?->id,
            'status' => $status,
            'properties' => $properties,
            'request' => $request,
        ]);
    }

    /**
     * Recursively redact sensitive fields and credential strings from arrays/values.
     */
    public function redactSensitiveData(mixed $value): mixed
    {
        if (is_array($value)) {
            $sanitized = [];
            foreach ($value as $key => $item) {
                if (is_string($key) && $this->isSensitiveKey($key)) {
                    $sanitized[$key] = '[REDACTED]';
                } else {
                    $sanitized[$key] = $this->redactSensitiveData($item);
                }
            }

            return $sanitized;
        }

        if (is_object($value)) {
            if (method_exists($value, 'toArray')) {
                return $this->redactSensitiveData($value->toArray());
            }

            return $this->redactSensitiveData((array) $value);
        }

        if (is_string($value)) {
            return $this->sanitizeString($value);
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function persist(array $attributes): SystemActivityLog
    {
        $request = $attributes['request'] ?? (app()->bound('request') ? request() : null);
        $request = $request instanceof Request ? $request : null;

        $actor = $attributes['user'] ?? Auth::user();
        $actorUser = $actor instanceof User ? $actor : null;
        $userId = $attributes['user_id'] ?? $actorUser?->id;

        if ($actorUser === null && $userId !== null) {
            $actorUser = User::with(['employee', 'roles'])->find($userId);
        }

        $actorName = $attributes['actor_name']
            ?? $actorUser?->employee?->full_name
            ?? $actorUser?->username;

        $actorRole = $attributes['actor_role'] ?? null;
        if ($actorRole === null && $actorUser !== null) {
            $roles = $actorUser->getRoleNames();
            $actorRole = $roles->isNotEmpty() ? $roles->implode(', ') : null;
        }

        $subject = $attributes['subject'] ?? null;
        $subjectType = $attributes['subject_type'] ?? ($subject instanceof Model ? $subject::class : null);
        $subjectId = $attributes['subject_id'] ?? ($subject instanceof Model ? $subject->getKey() : null);

        $oldValues = isset($attributes['old_values']) && is_array($attributes['old_values'])
            ? $this->redactSensitiveData($attributes['old_values'])
            : null;

        $newValues = isset($attributes['new_values']) && is_array($attributes['new_values'])
            ? $this->redactSensitiveData($attributes['new_values'])
            : null;

        $properties = isset($attributes['properties']) && is_array($attributes['properties'])
            ? $this->redactSensitiveData($attributes['properties'])
            : null;

        $correlationId = $attributes['correlation_id']
            ?? $request?->headers->get('X-Correlation-ID')
            ?? $request?->attributes->get('correlation_id');

        return SystemActivityLog::create([
            'user_id' => $userId,
            'actor_name' => $actorName !== null ? Str::limit((string) $actorName, 255, '') : null,
            'actor_role' => $actorRole !== null ? Str::limit((string) $actorRole, 150, '') : null,
            'module' => Str::limit((string) ($attributes['module'] ?? 'System'), 50, ''),
            'feature' => Str::limit((string) ($attributes['feature'] ?? 'General'), 100, ''),
            'action' => Str::limit(strtoupper((string) ($attributes['action'] ?? self::ACTION_UPDATE)), 60, ''),
            'description' => isset($attributes['description'])
                ? $this->sanitizeString((string) $attributes['description'])
                : null,
            'subject_type' => $subjectType !== null ? Str::limit((string) $subjectType, 150, '') : null,
            'subject_id' => $subjectId !== null ? (int) $subjectId : null,
            'status' => Str::limit((string) ($attributes['status'] ?? self::STATUS_SUCCESS), 30, ''),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'properties' => $properties,
            'ip_address' => $attributes['ip_address'] ?? $request?->ip(),
            'user_agent' => ($ua = ($attributes['user_agent'] ?? $request?->userAgent())) !== null
                ? Str::limit((string) $ua, 500, '')
                : null,
            'correlation_id' => $correlationId !== null ? Str::limit((string) $correlationId, 100, '') : null,
            'created_at' => $attributes['created_at'] ?? now(),
        ]);
    }

    protected function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower(trim($key));
        foreach (self::SENSITIVE_KEY_FRAGMENTS as $fragment) {
            if ($normalized === $fragment || str_contains($normalized, $fragment)) {
                return true;
            }
        }

        // Precise matching for 'pin' to avoid false positives on benign words (e.g. 'shipping', 'mapping')
        if (preg_match('/(?:^|[_\-.])pin(?:$|[_\-.]|code)/i', $normalized) === 1) {
            return true;
        }

        return false;
    }

    protected function sanitizeString(string $value): string
    {
        $sanitized = preg_replace('/Bearer\s+[A-Za-z0-9\-\._~\+\/]+=*/i', 'Bearer [REDACTED]', $value) ?? $value;
        $sanitized = preg_replace('/eyJ[A-Za-z0-9_\-]+\.[A-Za-z0-9_\-]+\.[A-Za-z0-9_\-]+/', '[REDACTED_JWT]', $sanitized) ?? $sanitized;
        $sanitized = preg_replace(
            '/\b(client_secret|password|passphrase|access_token|refresh_token|id_token|api_key|apikey|private_key|secret|token|authorization)\b(\s*[:=]\s*)(?:"(?:[^"\\\\]|\\\\.)*"|\'(?:[^\'\\\\]|\\\\.)*\'|[^\s,;]+)/i',
            '$1$2[REDACTED]',
            $sanitized
        ) ?? $sanitized;

        return $sanitized;
    }
}
