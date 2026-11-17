<?php

namespace App\Support;

/**
 * Time-based one-time passwords (RFC 6238) as used by Google Authenticator,
 * Microsoft Authenticator, Authy, etc.: 6 digits, 30-second steps, SHA-1.
 */
class Totp
{
    public const PERIOD = 30;
    public const DIGITS = 6;
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function newSecret(): string
    {
        return self::base32Encode(random_bytes(20));
    }

    public static function uri(string $secret, string $account, string $issuer = 'NAVS Alumni'): string
    {
        return 'otpauth://totp/' . rawurlencode($issuer . ':' . $account)
            . '?secret=' . $secret . '&issuer=' . rawurlencode($issuer)
            . '&digits=' . self::DIGITS . '&period=' . self::PERIOD;
    }

    /**
     * Check a code, allowing one step of clock drift either way. Returns the
     * matching time step, or null. Codes at or before $lastCounter are refused
     * so a code can only be used once.
     */
    public static function verify(string $secret, string $code, ?int $lastCounter = null, ?int $now = null): ?int
    {
        $code = preg_replace('/\D/', '', $code);
        if (strlen($code) !== self::DIGITS) return null;

        $key = self::base32Decode($secret);
        $step = intdiv($now ?? time(), self::PERIOD);
        foreach ([0, -1, 1] as $offset) {
            $counter = $step + $offset;
            if ($lastCounter !== null && $counter <= $lastCounter) continue;
            if (hash_equals(self::code($key, $counter), $code)) return $counter;
        }
        return null;
    }

    public static function codeAt(string $secret, int $time): string
    {
        return self::code(self::base32Decode($secret), intdiv($time, self::PERIOD));
    }

    private static function code(string $key, int $counter): string
    {
        $hash = hash_hmac('sha1', pack('N2', 0, $counter), $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $value = ((ord($hash[$offset]) & 0x7F) << 24) | (ord($hash[$offset + 1]) << 16)
               | (ord($hash[$offset + 2]) << 8) | ord($hash[$offset + 3]);
        return str_pad((string) ($value % (10 ** self::DIGITS)), self::DIGITS, '0', STR_PAD_LEFT);
    }

    private static function base32Encode(string $bytes): string
    {
        $bits = '';
        foreach (str_split($bytes) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        $out = '';
        foreach (str_split($bits, 5) as $chunk) $out .= self::ALPHABET[bindec(str_pad($chunk, 5, '0'))];
        return $out;
    }

    private static function base32Decode(string $b32): string
    {
        $bits = '';
        foreach (str_split(strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $b32))) as $c) {
            $bits .= str_pad(decbin(strpos(self::ALPHABET, $c)), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) if (strlen($byte) === 8) $out .= chr(bindec($byte));
        return $out;
    }
}
