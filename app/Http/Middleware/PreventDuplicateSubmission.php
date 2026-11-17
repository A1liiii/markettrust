<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class PreventDuplicateSubmission
{
    /**
     * Handle an incoming request.
     *
     * Mencegah spam submission / race conditions pada request mutasi state (POST, PUT, PATCH, DELETE).
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Hanya terapkan pada HTTP method yang memodifikasi state
        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $next($request);
        }

        // Pengecualian: webhook callback eksternal atau rute non-state-changing
        if ($this->shouldSkip($request)) {
            return $next($request);
        }

        $userIdentifier = $request->user()?->user_id ?? $request->ip();
        $routeIdentifier = $request->route()?->getName() ?? $request->path();

        // Buat sidik jari unik berdasarkan identitas pengguna, route, dan payload input
        $payload = $request->except([
            '_token',
            '_idempotency_token',
            'images',
            'evidence_files',
            'attachment',
            'password',
            'password_confirmation',
        ]);

        $fingerprint = hash('sha256', implode('|', [
            $userIdentifier,
            $request->method(),
            $routeIdentifier,
            json_encode($payload),
        ]));

        $lockKey = "idempotency:{$fingerprint}";

        // Coba peroleh kunci atomik selama 4 detik
        $acquired = Cache::add($lockKey, true, 4);

        if (! $acquired) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Permintaan Anda sedang diproses. Mohon tunggu sebentar.',
                ], 429);
            }

            return back()
                ->withInput()
                ->with('warning', 'Permintaan Anda sedang diproses. Mohon tidak menekan tombol berulang kali.');
        }

        try {
            $response = $next($request);

            // Jika response berupa validasi gagal (HTTP 422 atau redirect dengan session errors),
            // lepaskan kunci lebih awal agar user bisa langsung memperbaiki form input
            if ($response->getStatusCode() === 422 || session()->has('errors')) {
                Cache::forget($lockKey);
            }

            return $response;
        } catch (\Throwable $e) {
            // Jika terjadi exception, lepaskan kunci agar user tidak terkunci
            Cache::forget($lockKey);
            throw $e;
        }
    }

    /**
     * Tentukan apakah request harus dilewati dari proteksi idempotensi.
     */
    protected function shouldSkip(Request $request): bool
    {
        $path = $request->path();

        // Lewati webhook Midtrans (sudah punya mekanisme idempotensi signature sendiri)
        if (str_contains($path, 'midtrans/notification')) {
            return true;
        }

        // Lewati logout
        if ($path === 'logout') {
            return true;
        }

        // Lewati aksi toggle (karena aksi toggle sengaja dipanggil bolak-balik untuk like/unlike atau aktif/tutup)
        if (str_contains($path, '/like') || str_contains($path, 'toggle')) {
            return true;
        }

        return false;
    }
}
