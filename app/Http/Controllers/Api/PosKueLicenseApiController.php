<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PosKue\PosKueLicenseService;
use Illuminate\Http\Request;

class PosKueLicenseApiController extends Controller
{
    public function __construct(
        private PosKueLicenseService $licenseService
    ) {}

    /**
     * Aktivasi pertama aplikasi Flutter POS Kue.
     */
    public function activate(Request $request)
    {
        $validated = $request->validate([
            'email' => [
                'required',
                'email',
                'max:255',
            ],

            'license_key' => [
                'required',
                'string',
                'max:100',
            ],

            'device_uuid' => [
                'required',
                'string',
                'max:100',
            ],

            'device_name' => [
                'nullable',
                'string',
                'max:150',
            ],

            'app_version' => [
                'nullable',
                'string',
                'max:30',
            ],
        ]);

        $result = $this->licenseService->activate(
            $validated,
            $request->ip()
        );

        return response()->json(
            $result['data'],
            $result['status']
        );
    }

    /**
     * Validasi ulang lisensi dari perangkat terdaftar.
     */
    public function validateLicense(Request $request)
    {
        $validated = $request->validate([
            'license_id' => [
                'required',
                'integer',
                'min:1',
            ],

            'device_uuid' => [
                'required',
                'string',
                'max:100',
            ],

            'device_token' => [
                'required',
                'string',
                'size:64',
            ],

            'app_version' => [
                'nullable',
                'string',
                'max:30',
            ],
        ]);

        $result = $this->licenseService->validateDevice(
            $validated,
            $request->ip()
        );

        return response()->json(
            $result['data'],
            $result['status']
        );
    }
}
