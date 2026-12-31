<?php

namespace App\Services\PosKue;

use App\Models\License;
use App\Models\PosKueLicenseDevice;
use App\Models\PosKueLicenseEvent;
use App\Services\LicenseKeyService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class PosKueLicenseService
{
    public function __construct(
        private LicenseKeyService $keyService,
        private PosKueLicenseSigner $signer
    ) {}

    /**
     * Aktivasi pertama atau pengulangan aktivasi
     * dari perangkat yang sama.
     */
    public function activate(array $data, ?string $ip = null): array
    {
        try {
            return DB::transaction(function () use ($data, $ip) {

                $email = Str::lower(trim($data['email']));
                $deviceUuid = trim($data['device_uuid']);

                $hash = $this->keyService->hash(
                    trim($data['license_key'])
                );

                $license = License::where('license_hash', $hash)
                    ->lockForUpdate()
                    ->first();

                if (!$license) {
                    return $this->error(
                        404,
                        'Kode aktivasi tidak ditemukan.'
                    );
                }

                // Periksa email pembeli.
                if (
                    !$license->buyer_email ||
                    !hash_equals(
                        Str::lower(trim($license->buyer_email)),
                        $email
                    )
                ) {
                    return $this->error(
                        403,
                        'Email tidak sesuai dengan data pembelian.'
                    );
                }

                // Pastikan lisensi milik produk POS Kue.
                $license->load('product');

                if (
                    !$license->product ||
                    $license->product->code !==
                        config('pos_kue.product_code')
                ) {
                    return $this->error(
                        403,
                        'Lisensi bukan untuk produk POS Kue.'
                    );
                }

                if ($license->status !== 'active') {
                    return $this->error(
                        403,
                        'Lisensi tidak aktif.'
                    );
                }

                if (
                    $license->expires_at &&
                    $license->expires_at->isPast()
                ) {
                    return $this->error(
                        403,
                        'Lisensi sudah kedaluwarsa.'
                    );
                }
                
                // Cari UUID perangkat yang sudah pernah terdaftar.
                $existingDevice = PosKueLicenseDevice::where(
                    'device_uuid',
                    $deviceUuid
                )->lockForUpdate()->first();

                // UUID yang terikat pada lisensi lain hanya boleh
                // dipindahkan jika statusnya sudah released.
                if (
                    $existingDevice &&
                    (int) $existingDevice->license_id !== (int) $license->id &&
                    $existingDevice->status !== 'released'
                ) {
                    return $this->error(
                        409,
                        'Perangkat masih terikat pada lisensi lain. Hubungi admin.'
                    );
                }

                // Pada lisensi yang sama, perangkat active boleh aktivasi ulang.
                // Perangkat released boleh diaktifkan kembali.
                // Status replaced dan revoked tetap tidak boleh aktivasi ulang.
                if (
                    $existingDevice &&
                    (int) $existingDevice->license_id === (int) $license->id &&
                    !in_array($existingDevice->status, ['active', 'released'], true)
                ) {
                    return $this->error(
                        403,
                        'Perangkat sudah dinonaktifkan. Hubungi admin.'
                    );
                }


                // Periksa apakah lisensi sudah digunakan perangkat lain.
                $activeDevice = PosKueLicenseDevice::where(
                    'license_id',
                    $license->id
                )->where('status', 'active')->first();

                if (
                    $activeDevice &&
                    $activeDevice->device_uuid !== $deviceUuid
                ) {
                    return $this->error(
                        409,
                        'Lisensi sudah digunakan perangkat lain.'
                    );
                }

                $now = now();

                $offlineUntil = $now->copy()->addDays(
                    (int) config('pos_kue.offline_days', 7)
                );

                // Token rahasia untuk validasi selanjutnya.
                $deviceToken = bin2hex(random_bytes(32));

                if ($existingDevice) {
                    $device = $existingDevice;

                    // Perangkat released dapat diaktifkan kembali,
                    // baik pada lisensi yang sama maupun lisensi lain.
                    if ($device->status === 'released') {
                        $device->license_id = $license->id;
                        $device->activated_at = $now;
                        $device->status = 'active';
                    }
                } else {
                    $device = new PosKueLicenseDevice();

                    $device->license_id = $license->id;
                    $device->device_uuid = $deviceUuid;
                    $device->activated_at = $now;
                    $device->status = 'active';
                }


                $device->fill([
                    'device_name' => $data['device_name'] ?? null,
                    'platform' => 'android',
                    'app_version' => $data['app_version'] ?? null,
                    'device_token_hash' => hash(
                        'sha256',
                        $deviceToken
                    ),
                    'last_validated_at' => $now,
                    'offline_valid_until' => $offlineUntil,
                ]);

                $device->save();

                if (!$license->activated_at) {
                    $license->update([
                        'activated_at' => $now,
                    ]);
                }

                $this->recordEvent(
                    $license,
                    $device,
                    'activated',
                    'Lisensi POS Kue berhasil diaktifkan.',
                    $ip
                );

                $signedLicense = $this->createSignedLicense(
                    $license,
                    $device,
                    $now,
                    $offlineUntil
                );

                return [
                    'status' => 200,
                    'data' => [
                        'success' => true,
                        'message' => 'Lisensi POS Kue berhasil diaktifkan.',
                        'device_token' => $deviceToken,
                        'signed_license' => $signedLicense,
                    ],
                ];
            }, 3);

        } catch (Throwable $e) {
            report($e);

            return $this->error(
                500,
                'Terjadi kesalahan saat aktivasi lisensi.'
            );
        }
    }

    /**
     * Validasi ulang perangkat yang sudah aktif.
     */
    public function validateDevice(array $data, ?string $ip = null): array
    {
        try {
            return DB::transaction(function () use ($data, $ip) {

                $license = License::with('product')
                    ->whereKey($data['license_id'])
                    ->lockForUpdate()
                    ->first();

                if (
                    !$license ||
                    $license->status !== 'active' ||
                    !$license->product ||
                    $license->product->code !==
                        config('pos_kue.product_code')
                ) {
                    return $this->error(
                        403,
                        'Lisensi tidak aktif atau tidak ditemukan.'
                    );
                }

                if (
                    $license->expires_at &&
                    $license->expires_at->isPast()
                ) {
                    return $this->error(
                        403,
                        'Lisensi sudah kedaluwarsa.'
                    );
                }

                $device = PosKueLicenseDevice::where(
                    'license_id',
                    $license->id
                )->where(
                    'device_uuid',
                    $data['device_uuid']
                )->lockForUpdate()->first();

                if (!$device || $device->status !== 'active') {
                    return $this->error(
                        403,
                        'Perangkat tidak terdaftar atau tidak aktif.'
                    );
                }

                $providedHash = hash(
                    'sha256',
                    $data['device_token']
                );

                if (
                    !$device->device_token_hash ||
                    !hash_equals(
                        $device->device_token_hash,
                        $providedHash
                    )
                ) {
                    return $this->error(
                        403,
                        'Autentikasi perangkat gagal.'
                    );
                }

                $now = now();

                $offlineUntil = $now->copy()->addDays(
                    (int) config('pos_kue.offline_days', 7)
                );

                $device->update([
                    'last_validated_at' => $now,
                    'offline_valid_until' => $offlineUntil,
                    'app_version' => $data['app_version'] ??
                        $device->app_version,
                ]);

                $this->recordEvent(
                    $license,
                    $device,
                    'validated',
                    'Validasi lisensi POS Kue berhasil.',
                    $ip
                );

                return [
                    'status' => 200,
                    'data' => [
                        'success' => true,
                        'message' => 'Lisensi valid.',
                        'signed_license' => $this->createSignedLicense(
                            $license,
                            $device,
                            $now,
                            $offlineUntil
                        ),
                    ],
                ];
            }, 3);

        } catch (Throwable $e) {
            report($e);

            return $this->error(
                500,
                'Terjadi kesalahan saat validasi lisensi.'
            );
        }
    }

    private function createSignedLicense(
        License $license,
        PosKueLicenseDevice $device,
        $issuedAt,
        $offlineUntil
    ): array {
        return $this->signer->sign([
            'license_id' => $license->id,
            'product_code' => 'POS_KUE',
            'device_uuid' => $device->device_uuid,
            'status' => 'active',
            'issued_at' => $issuedAt->toISOString(),
            'offline_valid_until' => $offlineUntil->toISOString(),
            'expires_at' => $license->expires_at?->toISOString(),
        ]);
    }

    private function recordEvent(
        License $license,
        PosKueLicenseDevice $device,
        string $event,
        string $description,
        ?string $ip
    ): void {
        PosKueLicenseEvent::create([
            'license_id' => $license->id,
            'device_id' => $device->id,
            'event' => $event,
            'description' => $description,
            'ip_address' => $ip,
        ]);
    }

    private function error(
        int $status,
        string $message
    ): array {
        return [
            'status' => $status,
            'data' => [
                'success' => false,
                'message' => $message,
            ],
        ];
    }
}
