<?php

namespace App\Services\PosKue;

use RuntimeException;

class PosKueLicenseSigner
{
    /**
     * Menandatangani payload lisensi menggunakan Ed25519.
     */
    public function sign(array $payload): array
    {
        if (!function_exists('sodium_crypto_sign_detached')) {
            throw new RuntimeException(
                'Ekstensi PHP Sodium belum tersedia.'
            );
        }

        $secretBase64 = config(
            'pos_kue.license_signing_secret_key'
        );

        $secretKey = base64_decode(
            (string) $secretBase64,
            true
        );

        if (
            !$secretKey ||
            strlen($secretKey) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES
        ) {
            throw new RuntimeException(
                'Private key POS Kue tidak valid.'
            );
        }

        $json = json_encode(
            $payload,
            JSON_UNESCAPED_SLASHES |
            JSON_UNESCAPED_UNICODE |
            JSON_THROW_ON_ERROR
        );

        // Flutter akan memverifikasi bytes payload yang sama.
        $encodedPayload = $this->base64UrlEncode($json);

        $signature = sodium_crypto_sign_detached(
            $encodedPayload,
            $secretKey
        );

        return [
            'payload' => $encodedPayload,
            'signature' => $this->base64UrlEncode($signature),
        ];
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(
            strtr(base64_encode($data), '+/', '-_'),
            '='
        );
    }
}
