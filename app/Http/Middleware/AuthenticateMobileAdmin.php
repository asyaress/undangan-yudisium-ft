<?php

namespace App\Http\Middleware;

use App\Models\MobileDeviceToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateMobileAdmin
{
    /** Penanda (bukan rahasia) yang dikirim PWA /scan/ saat mode tanpa login. */
    public const PUBLIC_SCAN_TOKEN = 'public-scan';

    public function handle(Request $request, Closure $next): Response
    {
        $plain = $request->bearerToken();

        if ($plain === self::PUBLIC_SCAN_TOKEN) {
            if (! config('services.scan_public')) {
                return response()->json([
                    'message' => 'Scan tanpa login sedang dimatikan. Masuk dengan akun admin/panitia.',
                ], 401);
            }

            $request->attributes->set('mobileScannerDevice', true);
            $request->attributes->set('mobileDeviceLabel', 'PWA tanpa login');

            return $next($request);
        }

        if (! is_string($plain) || $plain === '') {
            return response()->json([
                'message' => 'Token aplikasi tidak ada. Silakan masuk ulang.',
            ], 401);
        }

        $scannerKey = (string) config('services.mobile_scanner_key');

        if ($scannerKey !== '' && hash_equals($scannerKey, $plain)) {
            $request->attributes->set('mobileScannerDevice', true);

            return $next($request);
        }

        $device = MobileDeviceToken::query()
            ->with('user')
            ->where('token_hash', MobileDeviceToken::hashToken($plain))
            ->first();

        $user = $device?->user;

        if (! $user || ! $user->is_admin) {
            return response()->json([
                'message' => 'Akses scanner ditolak server. Pastikan kode terbaru sudah di-deploy dan MOBILE_SCANNER_KEY=YFT-SCANNER-FT-INTERNAL-83P3 (lalu php artisan config:clear).',
            ], 401);
        }

        $device->forceFill(['last_used_at' => now()])->save();
        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);
        $request->attributes->set('mobileDevice', $device);

        return $next($request);
    }
}
