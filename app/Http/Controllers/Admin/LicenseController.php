<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\Product;
use App\Models\LicenseLog;
use App\Services\LicenseKeyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\PosKueLicenseDevice;

class LicenseController extends Controller
{
    /**
     * Daftar lisensi.
     */
    
    public function index()
    {
        $licenses = License::with([
            'product',
            'activation',
            'posKueDevices' => function ($query) {
                $query->where('status', 'active')
                    ->latest('activated_at');
            },
        ])
            ->latest()
            ->paginate(10);

        return view('admin.licenses.index', compact('licenses'));
    }


    /**
     * Form tambah lisensi.
     */
    public function create()
    {
        $products = Product::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.licenses.create', compact('products'));
    }

    /**
     * Simpan lisensi baru.
     */
    public function store(
        Request $request,
        LicenseKeyService $keyService
    ) {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'buyer_name' => ['required', 'string', 'max:255'],
            'buyer_email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $product = Product::where('id', $validated['product_id'])
            ->where('is_active', true)
            ->first();

        if (!$product) {
            return back()
                ->withInput()
                ->withErrors([
                    'product_id' => 'Produk tidak aktif.',
                ]);
        }

        // Buat key dan pastikan hash belum pernah digunakan.
        do {
            $plainKey = $keyService->generate();
            $keyHash = $keyService->hash($plainKey);
        } while (License::where('license_hash', $keyHash)->exists());

       $license = DB::transaction(function () use (
            $validated,
            $keyHash,
            $plainKey,
            $request
        ) {
            $license = License::create([
                'product_id' => $validated['product_id'],
                'license_hash' => $keyHash,
                'license_key_encrypted' => $plainKey,
                'buyer_name' => $validated['buyer_name'],
                'buyer_email' => $validated['buyer_email'] ?? null,
                'status' => 'active',
                'expires_at' => null,
                'notes' => $validated['notes'] ?? null,
            ]);

            LicenseLog::create([
                'license_id' => $license->id,
                'event' => 'created',
                'description' => 'License Key dibuat oleh admin.',
                'ip_address' => $request->ip(),
            ]);

            return $license;
        });

        // Key asli hanya dikirim melalui session untuk ditampilkan sekali.
        return redirect()
            ->route('admin.licenses.show-key', $license)
            ->with('generated_license_key', $plainKey);
    }

    /**
     * Menampilkan License Key satu kali.
     */
    public function showGeneratedKey(License $license)
    {
        $plainKey = session('generated_license_key');

        if (!$plainKey) {
            return redirect()
                ->route('admin.licenses.index')
                ->with('error', 'License Key asli tidak dapat ditampilkan kembali.');
        }

        return view('admin.licenses.generated', compact(
            'license',
            'plainKey'
        ));
    }

    public function show(License $license)
    {
        $license->load([
            'product',
            'activation',
            'posKueDevices' => function ($query) {
                $query->latest('activated_at');
            },
            'posKueEvents' => function ($query) {
                $query->latest();
            },
        ]);

        // Riwayat aktivitas menggunakan pagination.
        $logs = $license->logs()
            ->latest()
            ->paginate(15);

        return view('admin.licenses.show', compact(
            'license',
            'logs'
        ));
    }

    public function suspend(License $license)
    {
        if ($license->status === 'revoked') {
            return back()->with('error', 'Lisensi yang sudah dicabut tidak dapat diubah.');
        }

        if ($license->status === 'suspended') {
            return back()->with('error', 'Lisensi sudah dalam status suspend.');
        }

        DB::transaction(function () use ($license) {
            $license->update([
                'status' => 'suspended',
            ]);

            $license->logs()->create([
                'event' => 'suspended',
                'description' => 'Lisensi ditangguhkan oleh admin.',
                'ip_address' => request()->ip(),
            ]);
        });

        return back()->with('success', 'Lisensi berhasil di-suspend.');
    }

    public function reactivate(License $license)
    {
        if ($license->status !== 'suspended') {
            return back()->with('error', 'Hanya lisensi suspend yang dapat diaktifkan kembali.');
        }

        DB::transaction(function () use ($license) {
            $license->update([
                'status' => 'active',
            ]);

            $license->logs()->create([
                'event' => 'reactivated',
                'description' => 'Lisensi diaktifkan kembali oleh admin.',
                'ip_address' => request()->ip(),
            ]);
        });

        return back()->with('success', 'Lisensi berhasil diaktifkan kembali.');
    }

    public function revoke(License $license)
    {
        $revoked = DB::transaction(function () use ($license) {
            // Kunci data lisensi agar tidak diproses bersamaan.
            $lockedLicense = License::with(['product', 'activation'])
                ->whereKey($license->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedLicense->status === 'revoked') {
                return false;
            }

            // Cabut lisensi.
            $lockedLicense->update([
                'status' => 'revoked',
            ]);

            // Nonaktifkan ikatan aktivasi Google jika sudah ada.
            if ($lockedLicense->activation) {
                $lockedLicense->activation->update([
                    'status' => 'deactivated',
                ]);
            }

            // Penanganan khusus lisensi POS Kue.
            if ($lockedLicense->product?->code === 'POS_KUE') {
                $devices = $lockedLicense->posKueDevices()
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->get();

                foreach ($devices as $device) {
                    $device->update([
                        'status' => 'revoked',
                    ]);

                    // Catat riwayat pencabutan perangkat.
                    $device->events()->create([
                        'license_id' => $lockedLicense->id,
                        'event' => 'revoked',
                        'description' => 'Perangkat dinonaktifkan karena lisensi dicabut secara permanen oleh admin.',
                        'ip_address' => request()->ip(),
                    ]);
                }
            }

            // Catat riwayat lisensi.
            $lockedLicense->logs()->create([
                'event' => 'revoked',
                'description' => 'Lisensi dicabut secara permanen oleh admin.',
                'ip_address' => request()->ip(),
            ]);

            return true;
        });

        if (!$revoked) {
            return back()->with('error', 'Lisensi sudah dicabut.');
        }

        return back()->with(
            'success',
            'Lisensi berhasil dicabut secara permanen.'
        );
    }


    /**
     * Reset perangkat POS Kue oleh admin.
     *
     * Perangkat aktif sebelumnya akan diubah menjadi replaced.
     * Riwayat perangkat tetap dipertahankan.
     */
    public function resetDevice(License $license)
    {
        // Pastikan lisensi ini memang milik produk POS_KUE.
        if ($license->product?->code !== 'POS_KUE') {
            return back()->with(
                'error',
                'Reset perangkat hanya berlaku untuk lisensi POS Kue.'
            );
        }

        if ($license->status !== 'active') {
            return back()->with(
                'error',
                'Lisensi harus berstatus aktif untuk reset perangkat.'
            );
        }

        $resetCount = DB::transaction(function () use ($license) {
            $lockedLicense = License::whereKey($license->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedLicense->status !== 'active') {
                throw new \RuntimeException(
                    'Lisensi tidak lagi berstatus aktif.'
                );
            }

            $devices = PosKueLicenseDevice::where(
                'license_id',
                $lockedLicense->id
            )
                ->where('status', 'active')
                ->lockForUpdate()
                ->get();

            foreach ($devices as $device) {
                $device->update([
                    'status' => 'replaced',
                ]);

                $device->events()->create([
                    'license_id' => $lockedLicense->id,
                    'event' => 'replaced',
                    'description' =>
                        'Perangkat diganti melalui dashboard admin.',
                    'ip_address' => request()->ip(),
                ]);
            }

            $lockedLicense->logs()->create([
                'event' => 'device_reset',
                'description' =>
                    'Admin melakukan reset perangkat POS Kue. ' .
                    $devices->count() . ' perangkat dinonaktifkan.',
                'ip_address' => request()->ip(),
            ]);

            return $devices->count();
        });

        if ($resetCount === 0) {
            return back()->with(
                'error',
                'Tidak ditemukan perangkat aktif yang perlu di-reset.'
            );
        }

        return back()->with(
            'success',
            'Perangkat berhasil di-reset. Pembeli dapat melakukan aktivasi pada perangkat baru.'
        );
    }

    /**
     * Lepaskan perangkat POS Kue yang sudah berstatus replaced.
     * Perangkat dapat digunakan pada lisensi lain setelah dilepaskan.
     */
    public function releaseDevice(License $license, PosKueLicenseDevice $device)
    {
        if ($license->product?->code !== 'POS_KUE') {
            return back()->with(
                'error',
                'Release Device hanya berlaku untuk lisensi POS Kue.'
            );
        }

        $released = DB::transaction(function () use ($license, $device) {
            // Kunci lisensi sumber.
            $lockedLicense = License::whereKey($license->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Kunci perangkat dan pastikan milik lisensi ini.
            $lockedDevice = PosKueLicenseDevice::whereKey($device->id)
                ->where('license_id', $lockedLicense->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedDevice->status !== 'replaced') {
                return false;
            }

            $lockedDevice->update([
                'status' => 'released',
            ]);

            // Simpan event pada lisensi asal.
            $lockedDevice->events()->create([
                'license_id' => $lockedLicense->id,
                'event' => 'released',
                'description' =>
                    'Perangkat dilepaskan oleh admin dan diizinkan untuk digunakan pada lisensi lain.',
                'ip_address' => request()->ip(),
            ]);

            // Simpan juga riwayat pada log lisensi.
            $lockedLicense->logs()->create([
                'event' => 'device_released',
                'description' =>
                    'Admin melepaskan perangkat ' .
                    $lockedDevice->device_name .
                    ' (' . $lockedDevice->device_uuid . ').',
                'ip_address' => request()->ip(),
            ]);

            return true;
        });

        if (!$released) {
            return back()->with(
                'error',
                'Perangkat tidak dapat dilepaskan. Pastikan status perangkat adalah replaced.'
            );
        }

        return back()->with(
            'success',
            'Perangkat berhasil dilepaskan. Sekarang perangkat dapat digunakan pada lisensi lain.'
        );
    }

}