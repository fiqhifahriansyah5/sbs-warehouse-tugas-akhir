<?php

namespace App\Providers;

use App\Models\Notifikasi;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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
        View::composer('layouts.app', function ($view) {
            if (auth()->check()) {
                $notifikasiUnread = Notifikasi::where('is_read', false)->count();
                $notifikasiTerbaru = Notifikasi::with('barang')
                    ->latest('id')
                    ->take(5)
                    ->get();
                $view->with([
                    'notifikasiUnread' => $notifikasiUnread,
                    'notifikasiTerbaru' => $notifikasiTerbaru,
                ]);
            } else {
                $view->with([
                    'notifikasiUnread' => 0,
                    'notifikasiTerbaru' => collect(),
                ]);
            }
        });
    }
}
