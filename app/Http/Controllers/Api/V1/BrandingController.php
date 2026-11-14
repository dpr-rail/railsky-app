<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Public branding information (installation name + admin-uploaded logo) for
 * the mobile app. Needed before login, so no authentication; only exposes
 * the name and the logo, nothing else from the settings.
 */
class BrandingController extends Controller
{
    /**
     * GET /api/v1/branding
     */
    public function show(): JsonResponse
    {
        $settings = Settings::current();
        $disk = Storage::disk('public');
        $path = $settings->logo;
        $hasLogo = ! empty($path) && $disk->exists($path);

        return response()->json([
            'name' => $settings->name,
            'logo_url' => $hasLogo ? url('/api/v1/branding/logo') : null,
            'logo_hash' => $hasLogo ? md5($path.'|'.$disk->lastModified($path).'|'.$disk->size($path)) : null,
        ]);
    }

    /**
     * GET /api/v1/branding/logo
     */
    public function logo(Request $request): Response
    {
        $path = Settings::current()->logo;
        $disk = Storage::disk('public');

        if (empty($path) || ! $disk->exists($path)) {
            abort(404);
        }

        $etag = '"'.md5($path.'|'.$disk->lastModified($path).'|'.$disk->size($path)).'"';
        $headers = [
            'Content-Type' => $disk->mimeType($path) ?: 'application/octet-stream',
            'Cache-Control' => 'public, max-age=3600',
            'ETag' => $etag,
            // Uploaded SVGs must never run script when opened in a browser.
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($request->header('If-None-Match') === $etag) {
            return response('', 304, $headers);
        }

        return response($disk->get($path), 200, $headers);
    }
}
