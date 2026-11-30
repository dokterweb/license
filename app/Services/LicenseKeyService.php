<?php

namespace App\Services;

use RuntimeException;

class LicenseKeyService
{
    public function generate(): string
    {
        $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        $groups = [];

        for ($i = 0; $i < 3; $i++) {
            $group = '';

            for ($j = 0; $j < 4; $j++) {
                $index = random_int(
                    0,
                    strlen($characters) - 1
                );

                $group .= $characters[$index];
            }

            $groups[] = $group;
        }

        return 'HPP-' . implode('-', $groups);
    }

    public function hash(string $licenseKey): string
    {
        $pepper = config('license.key_pepper');

        if (!$pepper) {
            throw new RuntimeException(
                'LICENSE_KEY_PEPPER belum dikonfigurasi.'
            );
        }

        return hash_hmac(
            'sha256',
            strtoupper(trim($licenseKey)),
            $pepper
        );
    }
}