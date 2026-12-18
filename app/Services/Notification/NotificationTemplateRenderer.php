<?php

namespace App\Services\Notification;

use Illuminate\Validation\ValidationException;

class NotificationTemplateRenderer
{
    public const MAX_SUBJECT_LENGTH = 200;
    public const MAX_INTRO_LENGTH = 2000;
    public const MAX_OUTRO_LENGTH = 2000;

    /**
     * Forbidden directives / raw code constructs that must never be stored in a notification template.
     *
     * @var array<int, string>
     */
    protected const FORBIDDEN_PATTERNS = [
        '/\{\!\!/',
        '/\!\!\}/',
        '/<\?(?:php|=)?/i',
        '/\?>/',
        '/<\s*\/?\s*script\b/i',
        '/@(?:php|endphp|if|elseif|else|endif|foreach|endforeach|for|endfor|while|endwhile|include|extends|section|yield|inject|eval)\b/i',
    ];

    /**
     * Validate and normalize a template configuration input array against the allowed placeholder whitelist.
     * Returns null when all fields are empty (equivalent to Reset to Default).
     *
     * @param  array<string, mixed>  $input
     * @param  array<string, string>  $allowedPlaceholders  Map of placeholder_name => description
     * @return array{subject: string, intro: string, outro: string}|null
     *
     * @throws ValidationException
     */
    public function validateAndNormalize(array $input, array $allowedPlaceholders): ?array
    {
        $errors = [];

        $rawSubject = isset($input['subject']) ? (string) $input['subject'] : '';
        // Strip CR/LF immediately on subject to prevent email header injection
        $subject = trim((string) preg_replace('/[\r\n]+/', ' ', $rawSubject));

        $intro = isset($input['intro']) ? trim(str_replace("\r\n", "\n", (string) $input['intro'])) : '';
        $outro = isset($input['outro']) ? trim(str_replace("\r\n", "\n", (string) $input['outro'])) : '';

        if (mb_strlen($subject) > self::MAX_SUBJECT_LENGTH) {
            $errors['subject'][] = 'Subject email maksimal ' . self::MAX_SUBJECT_LENGTH . ' karakter.';
        }
        if (mb_strlen($intro) > self::MAX_INTRO_LENGTH) {
            $errors['intro'][] = 'Paragraf pembuka (Intro) maksimal ' . self::MAX_INTRO_LENGTH . ' karakter.';
        }
        if (mb_strlen($outro) > self::MAX_OUTRO_LENGTH) {
            $errors['outro'][] = 'Paragraf penutup (Outro) maksimal ' . self::MAX_OUTRO_LENGTH . ' karakter.';
        }

        $allowedKeys = array_keys($allowedPlaceholders);

        foreach (['subject' => $subject, 'intro' => $intro, 'outro' => $outro] as $field => $text) {
            if ($text === '') {
                continue;
            }

            foreach (self::FORBIDDEN_PATTERNS as $pattern) {
                if (preg_match($pattern, $text) === 1) {
                    $errors[$field][] = "Field {$field} mengandung sintaks kode/Blade/script yang tidak diizinkan.";
                    break;
                }
            }

            $this->validatePlaceholdersInField($field, $text, $allowedKeys, $errors);
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        if ($subject === '' && $intro === '' && $outro === '') {
            return null;
        }

        return [
            'subject' => $subject,
            'intro' => $intro,
            'outro' => $outro,
        ];
    }

    /**
     * Render a plain-text email Subject safely (strips CR/LF to prevent header injection, no HTML entities).
     *
     * @param  array<string, scalar|null>  $context
     * @param  array<int, string>|null  $allowedKeys
     */
    public function renderSubject(string $template, array $context, ?array $allowedKeys = null): string
    {
        $cleanTemplate = (string) preg_replace('/[\r\n]+/', ' ', $template);

        $rendered = preg_replace_callback(
            '/\{\{(.*?)\}\}/s',
            function (array $matches) use ($context, $allowedKeys): string {
                $token = trim($matches[1]);
                if (!preg_match('/^[a-zA-Z0-9_]+$/', $token)) {
                    return '';
                }
                if ($allowedKeys !== null && !in_array($token, $allowedKeys, true)) {
                    return '';
                }
                if (!array_key_exists($token, $context) || $context[$token] === null) {
                    return '';
                }

                return (string) preg_replace('/[\r\n]+/', ' ', (string) $context[$token]);
            },
            $cleanTemplate
        ) ?? $cleanTemplate;

        return trim($rendered);
    }

    /**
     * Render an HTML body segment (Intro or Outro) with strict HTML escaping on BOTH template text and placeholder values.
     * Newlines in template text are converted to <br>.
     *
     * @param  array<string, scalar|null>  $context
     * @param  array<int, string>|null  $allowedKeys
     */
    public function renderBodySegment(string $template, array $context, ?array $allowedKeys = null): string
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", trim($template));
        if ($normalized === '') {
            return '';
        }

        // Escape the entire template first so any raw HTML tags (<script>, <img onerror=...>) become inert text
        $escapedTemplate = e($normalized);

        $substituted = preg_replace_callback(
            '/\{\{(.*?)\}\}/s',
            function (array $matches) use ($context, $allowedKeys): string {
                $token = trim(html_entity_decode($matches[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
                if (!preg_match('/^[a-zA-Z0-9_]+$/', $token)) {
                    return '';
                }
                if ($allowedKeys !== null && !in_array($token, $allowedKeys, true)) {
                    return '';
                }
                if (!array_key_exists($token, $context) || $context[$token] === null) {
                    return '';
                }

                return e((string) $context[$token]);
            },
            $escapedTemplate
        ) ?? $escapedTemplate;

        return nl2br($substituted, false);
    }

    /**
     * @param  array<int, string>  $allowedKeys
     * @param  array<string, array<int, string>>  $errors
     */
    protected function validatePlaceholdersInField(
        string $field,
        string $text,
        array $allowedKeys,
        array &$errors
    ): void {
        if (preg_match_all('/\{\{(.*?)\}\}/s', $text, $matches)) {
            foreach ($matches[1] as $rawInner) {
                $token = trim($rawInner);
                if (!preg_match('/^[a-zA-Z0-9_]+$/', $token)) {
                    $errors[$field][] = " ekspresi placeholder '{{{$rawInner}}}' tidak valid. Gunakan format {{nama_placeholder}}.";
                    continue;
                }

                if (!in_array($token, $allowedKeys, true)) {
                    $errors[$field][] = "Placeholder '{{{$token}}}' tidak terdaftar pada daftar placeholder resmi untuk notifikasi ini.";
                }
            }
        }

        // Detect unclosed '{{' or stray '}}'
        $strippedValid = preg_replace('/\{\{[^{}]*\}\}/', '', $text) ?? $text;
        if (str_contains($strippedValid, '{{') || str_contains($strippedValid, '}}')) {
            $errors[$field][] = "Terdapat kurung kurawal placeholder '{{' atau '}}' yang tidak tertutup dengan benar.";
        }
    }
}
