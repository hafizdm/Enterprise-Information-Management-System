<?php

namespace App\Services\Notification;

use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class NotificationIdempotencyKeyGenerator
{
    public const MAX_KEY_LENGTH = 255;
    public const DEFAULT_MANUAL_BUCKET_SECONDS = 60;

    /**
     * Build a deterministic idempotency key for a scheduled notification slot.
     *
     * Format: sched:{module}:{notification_type}:{channel}:{utcSlot_YmdHis}Z
     * Identical instant in Asia/Jakarta or UTC always yields the exact same key.
     */
    public function forScheduledRun(
        string $module,
        string $notificationType,
        DateTimeInterface $scheduledFor,
        string $channel = 'email'
    ): string {
        $mod = $this->normalizeSegment($module, 'module');
        $type = $this->normalizeSegment($notificationType, 'notification_type');
        $chan = $this->normalizeSegment($channel, 'channel');

        $utcSlot = Carbon::instance($scheduledFor)
            ->copy()
            ->setTimezone('UTC')
            ->format('YmdHis');

        return $this->enforceLengthLimit("sched:{$mod}:{$type}:{$chan}:{$utcSlot}Z");
    }

    /**
     * Build a deterministic idempotency key for a manual notification dispatch.
     *
     * - When an explicit $clientRequestToken is supplied (e.g. preview modal token),
     *   duplicate form submissions with that token produce the exact same key.
     * - Otherwise, uses a deterministic time bucket + actor + canonicalized context hash
     *   to prevent accidental rapid double-clicks within $bucketSeconds.
     *
     * @param  array<string, mixed>  $context
     */
    public function forManualRun(
        string $module,
        string $notificationType,
        ?int $triggeredByUserId = null,
        array $context = [],
        ?string $clientRequestToken = null,
        ?DateTimeInterface $requestedAt = null,
        string $channel = 'email',
        int $bucketSeconds = self::DEFAULT_MANUAL_BUCKET_SECONDS
    ): string {
        if ($bucketSeconds < 1) {
            throw new InvalidArgumentException('bucketSeconds harus bernilai minimal 1 detik.');
        }

        $mod = $this->normalizeSegment($module, 'module');
        $type = $this->normalizeSegment($notificationType, 'notification_type');
        $chan = $this->normalizeSegment($channel, 'channel');
        $actor = $triggeredByUserId !== null ? 'u' . $triggeredByUserId : 'sys';

        $trimmedToken = $clientRequestToken !== null ? trim($clientRequestToken) : '';
        if ($trimmedToken !== '') {
            $tokenSegment = $this->normalizeToken($trimmedToken);

            return $this->enforceLengthLimit("manual:{$mod}:{$type}:{$chan}:{$actor}:tok:{$tokenSegment}");
        }

        $instant = $requestedAt !== null
            ? Carbon::instance($requestedAt)->copy()->setTimezone('UTC')
            : Carbon::now('UTC');

        $bucketTimestamp = intdiv($instant->getTimestamp(), $bucketSeconds) * $bucketSeconds;
        $bucketUtc = Carbon::createFromTimestampUTC($bucketTimestamp)->format('YmdHis');
        $contextHash = substr($this->hashCanonicalContext($context), 0, 16);

        return $this->enforceLengthLimit("manual:{$mod}:{$type}:{$chan}:{$actor}:{$bucketUtc}Z:{$contextHash}");
    }

    /**
     * Build a deterministic idempotency key for a transaction event notification.
     *
     * Format: event:{module}:{notification_type}:{channel}:{event_name}:{entity_type}:{entity_id}
     */
    public function forEventRun(
        string $module,
        string $notificationType,
        string $eventName,
        string $entityType,
        int|string $entityId,
        string $channel = 'email'
    ): string {
        $mod = $this->normalizeSegment($module, 'module');
        $type = $this->normalizeSegment($notificationType, 'notification_type');
        $chan = $this->normalizeSegment($channel, 'channel');
        $evt = $this->normalizeSegment($eventName, 'event_name');
        $entType = $this->normalizeSegment($entityType, 'entity_type');
        $entId = $this->normalizeSegment((string) $entityId, 'entity_id');

        return $this->enforceLengthLimit("event:{$mod}:{$type}:{$chan}:{$evt}:{$entType}:{$entId}");
    }

    /**
     * Build a deterministic idempotency key for a threshold breach episode notification.
     *
     * Format: thresh:{module}:{notification_type}:{channel}:{entity_type}:{entity_id}:{threshold_key}:ep{episode_number}
     */
    public function forThresholdEpisode(
        string $module,
        string $notificationType,
        string $entityType,
        int|string $entityId,
        string $thresholdKey,
        int $episodeNumber,
        string $channel = 'email'
    ): string {
        if ($episodeNumber < 1) {
            throw new InvalidArgumentException('episodeNumber harus bernilai minimal 1.');
        }

        $mod = $this->normalizeSegment($module, 'module');
        $type = $this->normalizeSegment($notificationType, 'notification_type');
        $chan = $this->normalizeSegment($channel, 'channel');
        $entType = $this->normalizeSegment($entityType, 'entity_type');
        $entId = $this->normalizeSegment((string) $entityId, 'entity_id');
        $tKey = $this->normalizeSegment($thresholdKey, 'threshold_key');

        return $this->enforceLengthLimit("thresh:{$mod}:{$type}:{$chan}:{$entType}:{$entId}:{$tKey}:ep{$episodeNumber}");
    }

    /**
     * Canonicalize an arbitrary associative/indexed context array and compute its SHA-256 hex digest.
     * Key order differences produce the exact same hash.
     *
     * @param  array<string, mixed>  $context
     */
    public function hashCanonicalContext(array $context): string
    {
        $canonical = $this->canonicalizeValue($context);

        return hash('sha256', json_encode($canonical, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]');
    }

    protected function normalizeSegment(string $raw, string $fieldName): string
    {
        $cleaned = strtolower(trim($raw));
        if ($cleaned === '') {
            throw new InvalidArgumentException("Segmen '{$fieldName}' untuk idempotency key tidak boleh kosong.");
        }

        $normalized = preg_replace('/[^a-z0-9_.-]+/', '_', $cleaned) ?? '';
        $normalized = trim($normalized, '_');

        if ($normalized === '') {
            throw new InvalidArgumentException("Segmen '{$fieldName}' tidak mengandung karakter yang valid.");
        }

        return $normalized;
    }

    protected function normalizeToken(string $token): string
    {
        $lower = strtolower($token);

        // Keep clean short alphanumeric/UUID tokens readable; hash long or non-ASCII tokens deterministically
        if (strlen($lower) <= 64 && preg_match('/^[a-z0-9_.-]+$/', $lower)) {
            return $lower;
        }

        return substr(hash('sha256', $token), 0, 32);
    }

    protected function canonicalizeValue(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            return array_map(fn ($item) => $this->canonicalizeValue($item), $value);
        }

        ksort($value);
        $result = [];
        foreach ($value as $k => $v) {
            // Omit null or empty-string filter values so ['vendor_id' => null] equals []
            if ($v === null || $v === '') {
                continue;
            }
            $result[(string) $k] = $this->canonicalizeValue($v);
        }

        return $result;
    }

    protected function enforceLengthLimit(string $key): string
    {
        if (strlen($key) <= self::MAX_KEY_LENGTH) {
            return $key;
        }

        $prefix = substr($key, 0, 180);
        $digest = hash('sha256', $key);

        return "{$prefix}:h:{$digest}";
    }
}
