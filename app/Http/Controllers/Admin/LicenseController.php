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
            'logs' => function ($query) {
                $query->latest();
            },
            'posKueDevices' => function ($query) {
                $query->latest('activated_at');
            },
            'posKueEvents' => function ($query) {
                $query->latest();
            },
        ]);

        return view('admin.licenses.show', compact('license'));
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
        if ($license->status === 'revoked') {
            return back()->with('error', 'Lisensi sudah dicabut.');
        }

        DB::transaction(function () use ($license) {
            $license->update([
                'status' => 'revoked',
            ]);

            // Nonaktifkan ikatan aktivasi Google jika sudah ada.
            if ($license->activation) {
                $license->activation->update([
                    'status' => 'deactivated',
                ]);
            }

            $license->logs()->create([
                'event' => 'revoked',
                'description' => 'Lisensi dicabut secara permanen oleh admin.',
                'ip_address' => request()->ip(),
            ]);
        });

        return back()->with('success', 'Lisensi berhasil dicabut secara permanen.');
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


}