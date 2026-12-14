<?php

namespace App\Services;

/** A domain-separated, opaque URL proof; never expose the stored legacy token in a URL. */
final class AssetQrPayload
{
    public const MAX_LENGTH = 512;
    public const ID_PATTERN = '[0-7][0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{25}';

    private static function base(): ?string
    {
        $url = config('app.url');
        if (!is_string($url) || strlen($url) > 200 || !filter_var($url, FILTER_VALIDATE_URL)) return null;
        $parts = parse_url($url);
        if (!$parts || !in_array($parts['scheme'] ?? null, ['http', 'https'], true)
            || !isset($parts['host'])
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) return null;
        return rtrim($url, '/').'/asset-qr/';
    }

    public static function proof(string $id, string $token): string
    {
        return hash_hmac('sha256', 'inspectra:asset-public-qr:v1:'.$id, $token);
    }

    public static function url(string $id, string $token): ?string
    {
        $base = self::base();
        return $base === null ? null : $base.$id.'/'.self::proof($id, $token);
    }

    public static function render(string $id, string $token): string
    {
        return self::url($id, $token) ?? 'inspectra:v1:'.$token;
    }

    /** @return array{kind:string,token?:string,id?:string,proof?:string}|null */
    public static function parse(string $payload): ?array
    {
        if (strlen($payload) > self::MAX_LENGTH) return null;
        if (preg_match('/\Ainspectra:v1:([a-f0-9]{64})\z/', $payload, $m)) return ['kind'=>'legacy','token'=>$m[1]];
        $base = self::base();
        if ($base !== null && preg_match('~\A'.preg_quote($base,'~').'('.self::ID_PATTERN.')/([a-f0-9]{64})\z~', $payload, $m)) {
            return ['kind'=>'url','id'=>$m[1],'proof'=>$m[2]];
        }
        return null;
    }

    public static function matches(array $parsed, string $id, string $token): bool
    {
        if ($parsed['kind'] === 'legacy') return hash_equals($token, $parsed['token']);
        return hash_equals($id, $parsed['id']) && hash_equals(self::proof($id, $token), $parsed['proof']);
    }
}
