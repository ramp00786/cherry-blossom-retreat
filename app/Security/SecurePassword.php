<?php

namespace App\Security;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Every password field is encrypted in the browser as RSA-OAEP(password|nonce).
 * The nonce is issued by the server, kept in the session, valid for 10 minutes
 * and usable once, so a captured request cannot be replayed.
 */
class SecurePassword
{
    private const KEY = 'rsa_nonces';

    public static function issueNonce(): string
    {
        $nonce = Str::random(32);
        $list = array_filter(session(self::KEY, []), fn ($exp) => $exp > time());
        $list[$nonce] = time() + 600;
        session([self::KEY => array_slice($list, -10, null, true)]);
        return $nonce;
    }

    /** Reads and decrypts one encrypted password field; null when missing, tampered or replayed. */
    public static function read(Request $request, string $field): ?string
    {
        $plain = RsaKeys::decrypt($request->input($field));
        if ($plain === null || ! str_contains($plain, '|')) return null;

        $pos = strrpos($plain, '|');
        $password = substr($plain, 0, $pos);
        $nonce = substr($plain, $pos + 1);

        $list = session(self::KEY, []);
        if (! isset($list[$nonce]) || $list[$nonce] < time()) return null;
        unset($list[$nonce]);
        session([self::KEY => $list]);

        return mb_strlen($password) <= 64 ? $password : null;
    }
}
