<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class VerifyHppSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $timestamp = $request->header('X-HPP-Timestamp');
        $nonce = $request->header('X-HPP-Nonce');
        $signature = $request->header('X-HPP-Signature');

        if (!$timestamp || !$nonce || !$signature) {
            return response()->json([
                'success' => false,
                'message' => 'Signature headers tidak lengkap.',
            ], 401);
        }

        if (!ctype_digit((string) $timestamp)) {
            return response()->json([
                'success' => false,
                'message' => 'Timestamp tidak valid.',
            ], 401);
        }

        // Maksimal selisih waktu 5 menit.
        if (abs(time() - (int) $timestamp) > 300) {
            return response()->json([
                'success' => false,
                'message' => 'Request sudah kedaluwarsa.',
            ], 401);
        }

        if (!preg_match('/^[a-zA-Z0-9\-]{16,100}$/', $nonce)) {
            return response()->json([
                'success' => false,
                'message' => 'Nonce tidak valid.',
            ], 401);
        }

        $secret = config('license.api_secret');

        if (!$secret) {
            return response()->json([
                'success' => false,
                'message' => 'API secret belum dikonfigurasi.',
            ], 500);
        }

        $body = $request->getContent();

        // Format yang sama akan digunakan oleh Google Apps Script.
        $message = $timestamp . "\n" . $nonce . "\n" . $body;

        $expectedSignature = hash_hmac(
            'sha256',
            $message,
            $secret
        );

        if (!hash_equals($expectedSignature, $signature)) {
            return response()->json([
                'success' => false,
                'message' => 'Signature tidak valid.',
            ], 401);
        }

        // Mencegah request yang sama dipakai berulang kali.
        try {
            DB::table('api_request_nonces')->insert([
                'nonce' => $nonce,
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Request sudah pernah digunakan.',
            ], 409);
        }

        return $next($request);
    }
}