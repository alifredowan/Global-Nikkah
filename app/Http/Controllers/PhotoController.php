<?php

namespace App\Http\Controllers;

use App\Models\Photo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class PhotoController extends Controller
{
    /**
     * Securely serve photo: unblurred only if authorized, otherwise server-side blurred (FR-2.2).
     */
    public function show(Request $request, Photo $photo): Response
    {
        // Marked as a background request so the session never remembers an image as the "previous page" to return to.
        $request->headers->set('X-Requested-With', 'XMLHttpRequest');

        if (! $photo->profile?->user?->is_active) {
            return $this->serveSvgSilhouette($photo);
        }

        $viewer = Auth::user();
        $photoOwner = $photo->profile?->user;

        if ($viewer && ! $viewer->is_active) {
            return $this->serveSvgSilhouette($photo);
        }

        if ($viewer && $photoOwner && $viewer->hasBlockedRelationshipWith($photoOwner)) {
            return $this->serveSvgSilhouette($photo);
        }

        if (! $photo->isOpenTo($viewer)) {
            return $this->serveSvgSilhouette($photo);
        }

        $isAuthorized = $viewer && $viewer->can('view', $photo);

        if ($isAuthorized) {
            return $this->serveOriginal($photo);
        }

        return $this->serveBlurred($photo);
    }

    protected function serveOriginal(Photo $photo): Response
    {
        $filePath = $photo->file_path;

        // If external URL (e.g. Unsplash demo image)
        if ($this->isTrustedExternalImageUrl($filePath)) {
            return redirect()->away($filePath);
        }

        // Local photos are private and can only be served after authorization.
        if (Storage::disk('private')->exists($filePath)) {
            $fullPath = Storage::disk('private')->path($filePath);
            $mime = mime_content_type($fullPath) ?: 'image/jpeg';

            return response(file_get_contents($fullPath), 200, [
                'Content-Type' => $mime,
                'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
            ]);
        }

        return $this->serveSvgSilhouette($photo);
    }

    protected function serveBlurred(Photo $photo): Response
    {
        $cacheDir = storage_path('app/blurred-photos');
        if (! is_dir($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }

        $cacheFile = $cacheDir.'/blurred_'.$photo->id.'.jpg';

        if (file_exists($cacheFile)) {
            return response(file_get_contents($cacheFile), 200, [
                'Content-Type' => 'image/jpeg',
                'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
            ]);
        }

        // Generate blurred version using GD
        $imageData = null;
        $filePath = $photo->file_path;

        if ($this->isTrustedExternalImageUrl($filePath)) {
            try {
                $res = Http::timeout(4)->get($filePath);
                if ($res->successful()) {
                    $imageData = $res->body();
                }
            } catch (\Throwable $e) {
                // fall through to SVG
            }
        } elseif (Storage::disk('private')->exists($filePath)) {
            $imageData = Storage::disk('private')->get($filePath);
        }

        if ($imageData && extension_loaded('gd')) {
            try {
                $im = @imagecreatefromstring($imageData);
                if ($im !== false) {
                    // Downscale slightly for stronger blur effect
                    $w = imagesx($im);
                    $h = imagesy($im);
                    $targetW = min(300, $w);
                    $targetH = (int) ($h * ($targetW / $w));

                    $thumb = imagecreatetruecolor($targetW, $targetH);
                    imagecopyresampled($thumb, $im, 0, 0, 0, 0, $targetW, $targetH, $w, $h);
                    imagedestroy($im);

                    // Apply strong pixelation & multiple passes of Gaussian blur
                    imagefilter($thumb, IMG_FILTER_PIXELATE, 22);
                    for ($i = 0; $i < 10; $i++) {
                        imagefilter($thumb, IMG_FILTER_GAUSSIAN_BLUR);
                    }

                    imagejpeg($thumb, $cacheFile, 65);
                    imagedestroy($thumb);

                    return response(file_get_contents($cacheFile), 200, [
                        'Content-Type' => 'image/jpeg',
                        'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
                    ]);
                }
            } catch (\Throwable $e) {
                // fall through
            }
        }

        return $this->serveSvgSilhouette($photo);
    }

    private function isTrustedExternalImageUrl(string $url): bool
    {
        $parsedUrl = parse_url($url);

        return ($parsedUrl['scheme'] ?? null) === 'https'
            && ($parsedUrl['host'] ?? null) === 'images.unsplash.com';
    }

    protected function serveSvgSilhouette(Photo $photo): Response
    {
        $gender = $photo->profile?->user?->gender ?? 'female';
        $icon = $gender === 'female' ? '🧕' : '🧔';
        $label = 'Photo protected';

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">
  <defs>
    <linearGradient id="g" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#064e3b" />
      <stop offset="100%" stop-color="#022c22" />
    </linearGradient>
  </defs>
  <rect width="100%" height="100%" fill="url(#g)" />
  <circle cx="200" cy="170" r="70" fill="#047857" opacity="0.4" />
  <text x="200" y="195" font-size="72" text-anchor="middle" font-family="sans-serif">{$icon}</text>
  <rect x="60" y="275" width="280" height="34" rx="17" fill="#000000" opacity="0.6" />
  <text x="200" y="297" font-size="13" font-weight="bold" fill="#fef3c7" text-anchor="middle" font-family="sans-serif">🔒 {$label}</text>
</svg>
SVG;

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
        ]);
    }
}
