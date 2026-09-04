<?php

declare(strict_types=1);

namespace DermaVault\Security;

use RuntimeException;

final class IdentifierCipher
{
    public function encrypt(string $identifier): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = sodium_crypto_secretbox($identifier, $nonce, $this->key());

        return base64_encode($nonce . $ciphertext);
    }

    public function decrypt(string $ciphertext): string
    {
        $payload = base64_decode($ciphertext, true);

        if ($payload === false || strlen($payload) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            throw new RuntimeException('Invalid encrypted identifier.');
        }

        $nonce = substr($payload, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $encryptedValue = substr($payload, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $identifier = sodium_crypto_secretbox_open($encryptedValue, $nonce, $this->key());

        if ($identifier === false) {
            throw new RuntimeException('Unable to decrypt identifier.');
        }

        return $identifier;
    }

    private function key(): string
    {
        return sodium_crypto_generichash(wp_salt('derma-vault-identifier'), '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
    }
}
