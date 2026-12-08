<?php

namespace App\Libraries;

final class ScreeningExplanation
{
    private const ALLOWED_SOURCES = ['model', 'groq', 'gemini', 'local'];

    public static function encode(array $assessment, ?array $screeningSummary = null): string
    {
        $data = [
            'source' => in_array($assessment['source'] ?? null, self::ALLOWED_SOURCES, true) ? $assessment['source'] : 'unknown',
            'reasoning' => mb_substr((string) ($assessment['reasoning'] ?? ''), 0, 2500),
        ];
        if ($screeningSummary !== null) {
            $data['screening'] = $screeningSummary;
        }
        return bin2hex(\Config\Services::encrypter()->encrypt(json_encode($data, JSON_THROW_ON_ERROR)));
    }

    public static function decode(?string $value): ?array
    {
        $data = self::decryptPayload($value);
        return is_array($data) && is_string($data['reasoning'] ?? null)
            ? ['source' => in_array($data['source'] ?? null, self::ALLOWED_SOURCES, true) ? $data['source'] : 'unknown', 'reasoning' => $data['reasoning']]
            : null;
    }

    public static function decodeScreening(?string $value): ?array
    {
        $data = self::decryptPayload($value);
        return is_array($data) && is_array($data['screening'] ?? null) ? $data['screening'] : null;
    }

    private static function decryptPayload(?string $value): ?array
    {
        if (!$value || !ctype_xdigit($value) || strlen($value) % 2 !== 0) return null;
        try {
            $data = json_decode(\Config\Services::encrypter()->decrypt(hex2bin($value)), true, 8, JSON_THROW_ON_ERROR);
            return is_array($data) ? $data : null;
        } catch (\Throwable $error) {
            return null;
        }
    }
}
