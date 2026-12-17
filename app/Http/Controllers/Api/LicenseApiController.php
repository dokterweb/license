<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Services\LicenseKeyService;
use App\Models\LicenseActivationTicket;
use App\Models\LicenseActivation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Google\Client as GoogleClient;
use Throwable;

class LicenseApiController extends Controller
{

    public function createSession(Request $request)
    {
        $validated = $request->validate([
            'id_token' => ['required', 'string'],
        ]);

        // 1. Verifikasi identitas Google.
        $google = $this->verifyGoogleToken($validated['id_token']);

        if (!$google) {
            return response()->json([
                'success' => false,
                'message' => 'Google ID Token tidak valid.',
            ], 401);
        }

        try {
            // 2. Cari aktivasi berdasarkan identitas unik Google.
            $activation = LicenseActivation::with([
                'license.product'
            ])
                ->where('google_sub', $google['sub'])
                ->first();

            if (!$activation) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun Google belum memiliki lisensi.',
                ], 403);
            }

            $license = $activation->license;

            // 3. Periksa status aktivasi dan lisensi.
            if (
                $activation->status !== 'active' ||
                !$license ||
                $license->status !== 'active'
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lisensi tidak aktif.',
                ], 403);
            }

            // 4. Periksa masa berlaku.
            if (
                $license->expires_at &&
                $license->expires_at->isPast()
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lisensi sudah kedaluwarsa.',
                ], 403);
            }

            // 5. Periksa status produk.
            if (!$license->product || !$license->product->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Produk sedang tidak tersedia.',
                ], 403);
            }

            // 6. Pastikan spreadsheet sudah terhubung.
            if (!$activation->spreadsheet_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Spreadsheet belum terhubung. Silakan selesaikan aktivasi.',
                ], 403);
            }

            // 7. Perbarui aktivitas terakhir.
            $activation->update([
                'google_email' => $google['email'],
                'last_seen_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Login berhasil.',
                'buyer' => [
                    'google_email' => $activation->google_email,
                    'buyer_name' => $license->buyer_name,
                ],
                'license' => [
                    'product' => $license->product->name,
                    'status' => $license->status,
                    'expires_at' => $license->expires_at,
                ],
                'spreadsheet_id' => $activation->spreadsheet_id,
            ]);

        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memeriksa sesi.',
            ], 500);
        }
    }


    private function verifyGoogleToken(string $idToken): ?array
    {
        try {
            $client = new GoogleClient([
                'client_id' => config('license.google_client_id'),
            ]);

            $payload = $client->verifyIdToken($idToken);

            if (!$payload) {
                return null;
            }

            if (
                empty($payload['sub']) ||
                empty($payload['email']) ||
                empty($payload['email_verified'])
            ) {
                return null;
            }

            return $payload;

        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    public function activate(
        Request $request,
        LicenseKeyService $keyService
    ) {
        $validated = $request->validate([
            'license_key' => ['required', 'string', 'max:100'],
            'id_token' => ['required', 'string'],
        ]);

        $google = $this->verifyGoogleToken($validated['id_token']);

        if (!$google) {
            return response()->json([
                'success' => false,
                'message' => 'Google ID Token tidak valid.',
            ], 401);
        }

        $googleSub = $google['sub'];
        $googleEmail = $google['email'];

        try {
            $result = DB::transaction(function () use (
                $validated,
                $keyService,
                $googleSub,
                $googleEmail,
                $request
            ) {
                $hash = $keyService->hash(
                    $validated['license_key']
                );

                $license = License::where('license_hash', $hash)
                    ->lockForUpdate()
                    ->first();

                if (!$license) {
                    return [
                        'status' => 404,
                        'data' => [
                            'success' => false,
                            'message' => 'License Key tidak ditemukan.',
                        ],
                    ];
                }

                if ($license->status !== 'active') {
                    return [
                        'status' => 403,
                        'data' => [
                            'success' => false,
                            'message' => 'Lisensi tidak aktif.',
                        ],
                    ];
                }

                if (
                    $license->expires_at &&
                    $license->expires_at->isPast()
                ) {
                    return [
                        'status' => 403,
                        'data' => [
                            'success' => false,
                            'message' => 'Lisensi sudah kedaluwarsa.',
                        ],
                    ];
                }

                $license->load('product', 'activation');

                if (!$license->product || !$license->product->is_active) {
                    return [
                        'status' => 403,
                        'data' => [
                            'success' => false,
                            'message' => 'Produk sedang tidak tersedia.',
                        ],
                    ];
                }

                $activation = $license->activation;

                if ($activation) {
                    if ($activation->google_sub !== $googleSub) {
                        return [
                            'status' => 403,
                            'data' => [
                                'success' => false,
                                'message' => 'Lisensi sudah terikat dengan akun Google lain.',
                            ],
                        ];
                    }

                    if ($activation->status !== 'active') {
                        return [
                            'status' => 403,
                            'data' => [
                                'success' => false,
                                'message' => 'Aktivasi lisensi tidak aktif. Hubungi admin.',
                            ],
                        ];
                    }

                    $activation->update([
                        'google_email' => $googleEmail,
                        'last_seen_at' => now(),
                    ]);

                    $event = 'validated';

                } else {
                    $activation = $license->activation()->create([
                        'google_sub' => $googleSub,
                        'google_email' => $googleEmail,
                        'activated_at' => now(),
                        'last_seen_at' => now(),
                        'status' => 'active',
                    ]);

                    $license->update([
                        'activated_at' => now(),
                    ]);

                    $event = 'activated';
                }

                $license->logs()->create([
                    'event' => $event,
                    'google_email' => $googleEmail,
                    'description' => $event === 'activated'
                        ? 'Lisensi berhasil diaktivasi.'
                        : 'Lisensi berhasil divalidasi.',
                    'ip_address' => $request->ip(),
                ]);

                // Batalkan tiket lama yang belum selesai digunakan.
                $activation->tickets()
                    ->whereNull('consumed_at')
                    ->whereNull('revoked_at')
                    ->update([
                        'revoked_at' => now(),
                        'updated_at' => now(),
                    ]);
                
                // Buat tiket baru yang berlaku 10 menit.
                $plainTicket = bin2hex(random_bytes(32));
                
                $ticket = $activation->tickets()->create([
                    'token_hash' => hash('sha256', $plainTicket),
                    'expires_at' => now()->addMinutes(10),
                ]);
                

               return [
                    'status' => 200,
                    'data' => [
                        'success' => true,
                        'message' => $event === 'activated'
                            ? 'Lisensi berhasil diaktivasi.'
                            : 'Lisensi valid.',
                
                        'activation_ticket' => $plainTicket,
                
                        'ticket_expires_at' => $ticket->expires_at,
                
                        'license' => [
                            'product' => $license->product->name,
                            'buyer_name' => $license->buyer_name,
                            'google_email' => $googleEmail,
                            'status' => 'active',
                            'expires_at' => $license->expires_at,
                        ],
                    ],
                ];
            });

            return response()->json(
                $result['data'],
                $result['status']
            );

        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan pada server.',
            ], 500);
        }
    }

    public function validateLicense(
        Request $request,
        LicenseKeyService $keyService
    ) {
        $validated = $request->validate([
            'license_key' => ['required', 'string', 'max:100'],
            'id_token' => ['required', 'string'],
        ]);

        $google = $this->verifyGoogleToken($validated['id_token']);

        if (!$google) {
            return response()->json([
                'success' => false,
                'message' => 'Google ID Token tidak valid.',
            ], 401);
        }

        try {
            $hash = $keyService->hash($validated['license_key']);

            $license = License::with(['product', 'activation'])
                ->where('license_hash', $hash)
                ->first();

            if (!$license || $license->status !== 'active') {
                return response()->json([
                    'success' => false,
                    'message' => 'Lisensi tidak aktif atau tidak ditemukan.',
                ], 403);
            }

            if (
                $license->expires_at &&
                $license->expires_at->isPast()
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lisensi sudah kedaluwarsa.',
                ], 403);
            }

            if (!$license->product || !$license->product->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Produk sedang tidak tersedia.',
                ], 403);
            }

            $activation = $license->activation;

            if (
                !$activation ||
                $activation->status !== 'active' ||
                $activation->google_sub !== $google['sub']
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun Google tidak memiliki akses ke lisensi ini.',
                ], 403);
            }

            $activation->update([
                'google_email' => $google['email'],
                'last_seen_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Lisensi valid.',
                'license' => [
                    'product' => $license->product->name,
                    'status' => 'active',
                    'expires_at' => $license->expires_at,
                ],
            ]);

        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan pada server.',
            ], 500);
        }
    }
    
    
    public function redeemActivationTicket(Request $request)
    {
        \Log::info('REDEEM TICKET REQUEST MASUK', [
            'time' => now()->toDateTimeString(),
            'ip' => request()->ip(),
        ]);

        $validated = $request->validate([
            'ticket' => ['required', 'string', 'size:64'],
        ]);
    
        try {
            $result = DB::transaction(function () use ($validated) {
    
                $ticketHash = hash(
                    'sha256',
                    $validated['ticket']
                );
    
                $ticket = LicenseActivationTicket::where(
                    'token_hash',
                    $ticketHash
                )
                    ->lockForUpdate()
                    ->first();
    
                if (!$ticket) {
                    return [
                        'status' => 404,
                        'data' => [
                            'success' => false,
                            'message' => 'Tiket aktivasi tidak ditemukan.',
                        ],
                    ];
                }
    
                if ($ticket->revoked_at) {
                    return [
                        'status' => 403,
                        'data' => [
                            'success' => false,
                            'message' => 'Tiket aktivasi sudah dibatalkan.',
                        ],
                    ];
                }
    
                if ($ticket->expires_at->isPast()) {
                    return [
                        'status' => 403,
                        'data' => [
                            'success' => false,
                            'message' => 'Tiket aktivasi sudah kedaluwarsa.',
                        ],
                    ];
                }
    
                if ($ticket->consumed_at) {
                    return [
                        'status' => 409,
                        'data' => [
                            'success' => false,
                            'message' => 'Tiket aktivasi sudah selesai digunakan.',
                        ],
                    ];
                }
    
                $activation = $ticket->activation;

                if (!$activation) {
                    return [
                        'status' => 404,
                        'data' => [
                            'success' => false,
                            'message' => 'Data aktivasi tidak ditemukan.',
                        ],
                    ];
                }
                
                $license = $activation->license;
                
                if (!$license) {
                    return [
                        'status' => 404,
                        'data' => [
                            'success' => false,
                            'message' => 'Data lisensi tidak ditemukan.',
                        ],
                    ];
                }
                
                $license->load('product');
    
                if (
                    $activation->status !== 'active' ||
                    $license->status !== 'active' ||
                    !$license->product ||
                    !$license->product->is_active ||
                    ($license->expires_at && $license->expires_at->isPast())
                ) {
                    return [
                        'status' => 403,
                        'data' => [
                            'success' => false,
                            'message' => 'Lisensi tidak lagi aktif.',
                        ],
                    ];
                }
    
                return [
                    'status' => 200,
                    'data' => [
                        'success' => true,
                        'message' => 'Tiket berhasil diverifikasi.',
                        'activation' => [
                            'id' => $activation->id,
                            'google_sub' => $activation->google_sub,
                            'google_email' => $activation->google_email,
                            'spreadsheet_id' => $activation->spreadsheet_id,
                        ],
                        'license' => [
                            'id' => $license->id,
                            'product' => $license->product->name,
                            'buyer_name' => $license->buyer_name,
                        ],
                    ],
                ];
            });
    
            return response()->json(
                $result['data'],
                $result['status']
            );
    
        } catch (Throwable $e) {
            report($e);
    
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memverifikasi tiket.',
            ], 500);
        }
    }
    

    public function completeActivation(Request $request)
    {
        $validated = $request->validate([
            'ticket' => ['required', 'string', 'size:64'],
            'spreadsheet_id' => [
                'required',
                'string',
                'min:20',
                'max:200',
                'regex:/^[a-zA-Z0-9_-]+$/',
            ],
        ]);
    
        try {
            $result = DB::transaction(function () use ($validated) {
    
                $ticketHash = hash('sha256', $validated['ticket']);
    
                $ticket = LicenseActivationTicket::where('token_hash', $ticketHash)
                    ->lockForUpdate()
                    ->first();
    
                if (!$ticket) {
                    return [
                        'status' => 404,
                        'data' => [
                            'success' => false,
                            'message' => 'Tiket aktivasi tidak ditemukan.',
                        ],
                    ];
                }
    
                if ($ticket->revoked_at) {
                    return [
                        'status' => 403,
                        'data' => [
                            'success' => false,
                            'message' => 'Tiket aktivasi sudah dibatalkan.',
                        ],
                    ];
                }
    
                // Kunci data aktivasi agar tidak terjadi perubahan bersamaan.
                $activation = LicenseActivation::whereKey($ticket->license_activation_id)
                    ->lockForUpdate()
                    ->first();
    
                if (!$activation) {
                    return [
                        'status' => 404,
                        'data' => [
                            'success' => false,
                            'message' => 'Data aktivasi tidak ditemukan.',
                        ],
                    ];
                }
    
                // Periksa kembali status lisensi.
                $license = License::with('product')
                    ->whereKey($activation->license_id)
                    ->lockForUpdate()
                    ->first();
    
                if (
                    !$license ||
                    $activation->status !== 'active' ||
                    $license->status !== 'active' ||
                    !$license->product ||
                    !$license->product->is_active ||
                    ($license->expires_at && $license->expires_at->isPast())
                ) {
                    return [
                        'status' => 403,
                        'data' => [
                            'success' => false,
                            'message' => 'Lisensi tidak lagi aktif.',
                        ],
                    ];
                }
    
                $spreadsheetId = $validated['spreadsheet_id'];
    
                // Jangan izinkan Spreadsheet ID diganti sembarangan.
                if (
                    $activation->spreadsheet_id &&
                    $activation->spreadsheet_id !== $spreadsheetId
                ) {
                    return [
                        'status' => 409,
                        'data' => [
                            'success' => false,
                            'message' => 'Lisensi sudah terhubung dengan spreadsheet lain.',
                        ],
                    ];
                }
    
                // Jika request sebelumnya berhasil tetapi responsnya gagal diterima,
                // pengiriman ulang dengan ID yang sama tetap dianggap berhasil.
                if ($ticket->consumed_at) {
                    return [
                        'status' => 200,
                        'data' => [
                            'success' => true,
                            'message' => 'Aktivasi sebelumnya sudah berhasil diselesaikan.',
                            'spreadsheet_id' => $activation->spreadsheet_id,
                        ],
                    ];
                }
    
                if ($ticket->expires_at->isPast()) {
                    return [
                        'status' => 403,
                        'data' => [
                            'success' => false,
                            'message' => 'Tiket aktivasi sudah kedaluwarsa.',
                        ],
                    ];
                }
    
                // Simpan Spreadsheet ID pembeli.
                $activation->update([
                    'spreadsheet_id' => $spreadsheetId,
                    'last_seen_at' => now(),
                ]);
    
                // Tandai tiket sudah selesai digunakan.
                $ticket->update([
                    'consumed_at' => now(),
                ]);
    
                return [
                    'status' => 200,
                    'data' => [
                        'success' => true,
                        'message' => 'Aktivasi berhasil diselesaikan.',
                        'spreadsheet_id' => $spreadsheetId,
                    ],
                ];
            });
    
            return response()->json(
                $result['data'],
                $result['status']
            );
    
        } catch (Throwable $e) {
            report($e);
    
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyelesaikan aktivasi.',
            ], 500);
        }
    }

    public function ping()
    {
        return response()->json([
            'success' => true,
            'message' => 'HPP License Server connected.',
            'server_time' => now()->toDateTimeString(),
        ]);
    }


    public function checkActivationStatus(Request $request)
    {
        $validated = $request->validate([
            'ticket' => ['required', 'string', 'size:64'],
        ]);

        $ticketHash = hash('sha256', $validated['ticket']);

        $ticket = LicenseActivationTicket::with('activation')
            ->where('token_hash', $ticketHash)
            ->first();

        if (!$ticket) {
            return response()->json([
                'success' => false,
                'message' => 'Tiket aktivasi tidak ditemukan.',
            ], 404);
        }

        if ($ticket->revoked_at) {
            return response()->json([
                'success' => false,
                'message' => 'Tiket aktivasi sudah dibatalkan.',
            ], 403);
        }

        if ($ticket->consumed_at && $ticket->activation?->spreadsheet_id) {
            return response()->json([
                'success' => true,
                'completed' => true,
                'message' => 'Aktivasi berhasil diselesaikan.',
            ]);
        }

        if ($ticket->expires_at->isPast()) {
            return response()->json([
                'success' => false,
                'completed' => false,
                'message' => 'Tiket aktivasi sudah kedaluwarsa.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'completed' => false,
            'message' => 'Spreadsheet sedang diproses.',
        ]);
    }

}