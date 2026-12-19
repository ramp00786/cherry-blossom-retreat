<?php

namespace App\Security;

use phpseclib3\Crypt\PublicKeyLoader;
use phpseclib3\Crypt\RSA;
use Throwable;

/**
 * RSA key pair used to encrypt passwords in the browser before they are sent
 * (checklist A1.1). The private key lives in storage/, outside the web root,
 * and is created automatically the first time it is needed.
 */
class RsaKeys
{
    private static function path(): string
    {
        return storage_path('app/private/keys/login-rsa.pem');
    }

    private static function privateKey(): RSA\PrivateKey
    {
        $file = self::path();
        if (! is_file($file)) {
            if (! is_dir(dirname($file))) mkdir(dirname($file), 0700, true);
            file_put_contents($file, RSA::createKey(2048)->toString('PKCS8'), LOCK_EX);
            @chmod($file, 0600);
        }
        return PublicKeyLoader::loadPrivateKey(file_get_contents($file));
    }

    /** SPKI public key (base64, no PEM headers) for WebCrypto. */
    public static function publicSpki(): string
    {
        $pem = self::privateKey()->getPublicKey()->toString('PKCS8');
        return preg_replace('/-----[A-Z ]+-----|\s+/', '', $pem);
    }

    /** Decrypts an RSA-OAEP (SHA-256) payload; returns null if it is invalid. */
    public static function decrypt(?string $base64): ?string
    {
        if (! is_string($base64) || strlen($base64) > 1024) return null;
        $raw = base64_decode($base64, true);
        if ($raw === false || $raw === '') return null;
        try {
            $plain = self::privateKey()->withPadding(RSA::ENCRYPTION_OAEP)->withHash('sha256')->withMGFHash('sha256')->decrypt($raw);
            return is_string($plain) ? $plain : null;
        } catch (Throwable) {
            return null;
        }
    }
}
