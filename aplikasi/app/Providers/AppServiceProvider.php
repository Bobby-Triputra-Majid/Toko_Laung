<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        // Akses lewat tunnel HTTPS (ngrok) / reverse proxy hosting: percayai header X-Forwarded-*
        // agar URL aset & form memakai https. Aktif hanya bila TRUSTED_PROXIES diisi di .env.
        if ($proxy = env('TRUSTED_PROXIES')) {
            TrustProxies::at($proxy === '*' ? '*' : explode(',', $proxy));
        }
        // NFR-08: hindari query N+1 dengan eager loading otomatis pada koleksi
        Model::automaticallyEagerLoadRelationships();
    }
}
