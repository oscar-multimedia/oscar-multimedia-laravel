<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Schema;
use App\Models\Profile;

use Illuminate\Support\Facades\Cache;
use App\Models\Kategori;
use App\Models\Kontak;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrap();
        
        // Fix for local Windows SSL error when uploading to Cloudinary
        if (PHP_OS_FAMILY === 'Windows' && file_exists(base_path('cacert.pem'))) {
            $cacertPath = base_path('cacert.pem');
            putenv('CURL_CA_BUNDLE=' . $cacertPath);
            @ini_set('curl.cainfo', $cacertPath);
            @ini_set('openssl.cafile', $cacertPath);

            if (
                class_exists(\Cloudinary\Cloudinary::class)
                && method_exists(\Cloudinary\Cloudinary::class, 'setDefaultHttpClient')
                && class_exists(\GuzzleHttp\Client::class)
            ) {
                \Cloudinary\Cloudinary::setDefaultHttpClient(
                    new \GuzzleHttp\Client(['verify' => $cacertPath])
                );
            }
        }

        // Enforce HTTPS for routes, assets, and URLs when running in production or behind HTTPS proxy
        if ($this->app->environment('production') || env('APP_ENV') === 'production' || request()->server('HTTP_X_FORWARDED_PROTO') === 'https' || (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // Share profileData & kategoris efficiently with file caching
        View::composer(['layouts.guest', 'layouts.app', 'layouts.partials.topbar-lading'], function ($view) {
            $sharedProfile = Cache::remember('site_profile', 3600, function () {
                try {
                    return Profile::first();
                } catch (\Throwable $e) {
                    return null;
                }
            });

            $sharedKategoris = Cache::remember('site_kategoris', 3600, function () {
                try {
                    return Kategori::all();
                } catch (\Throwable $e) {
                    return collect();
                }
            });

            $sharedKontak = Cache::remember('site_kontak', 3600, function () {
                try {
                    return Kontak::first();
                } catch (\Throwable $e) {
                    return null;
                }
            });

            $view->with('profileData', $sharedProfile);
            $view->with('kategoris', $sharedKategoris);
            $view->with('kontakSite', $sharedKontak);
        });
    }
}

if (!function_exists('cloudinary_url')) {
    function cloudinary_url($path, $transformations = 'f_webp,q_auto:eco') {
        if (!$path) return '';
        $isPdf = str_ends_with(strtolower((string) parse_url($path, PHP_URL_PATH)), '.pdf');
        $trans = ($transformations === null || $transformations === '' || $isPdf)
            ? ''
            : trim($transformations, '/');
        if ($trans !== '') {
            $trans = str_replace('f_auto', 'f_webp', $trans);
            if (str_contains($trans, 'q_auto') && !str_contains($trans, 'q_auto:')) {
                $trans = str_replace('q_auto', 'q_auto:eco', $trans);
            }
        }

        // Jika path sudah berupa URL Cloudinary lengkap (misal tersimpan di DB)
        if (str_contains($path, 'res.cloudinary.com')) {
            if ($trans === '') {
                return $path;
            }
            if (preg_match('#/image/upload/(?:([a-zA-Z0-9_,:]+)/)?(.*)$#', $path, $matches)) {
                $firstSegment = $matches[1] ?? '';
                // Jika sudah ada segment transformasi (mengandung _ atau , atau :)
                if ($firstSegment && (str_contains($firstSegment, '_') || str_contains($firstSegment, ',') || str_contains($firstSegment, ':'))) {
                    return preg_replace('#/image/upload/[^/]+/#', '/image/upload/' . $trans . '/', $path, 1);
                } else {
                    return preg_replace('#/image/upload/#', '/image/upload/' . $trans . '/', $path, 1);
                }
            }
            return $path;
        }

        // Jika URL eksternal http/https non-Cloudinary
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        try {
            $cloudName = config('services.cloudinary.cloud_name') ?: env('EXTERNAL_S3_CLOUDINARY_NAME', 'wetpkzmj');
        } catch (\Throwable $e) {
            $cloudName = env('EXTERNAL_S3_CLOUDINARY_NAME', 'wetpkzmj');
        }
        $cleanPath = ltrim($path, '/');
        $transSegment = $trans !== '' ? $trans . '/' : '';
        return "https://res.cloudinary.com/{$cloudName}/image/upload/{$transSegment}{$cleanPath}";
    }
}
