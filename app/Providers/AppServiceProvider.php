<?php

namespace App\Providers;

use App\Models\CartItem;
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
        View::composer('partials.navbar', function ($view): void {
            $userId = auth()->id();

            $view->with('cartCount', $userId
                ? (int) CartItem::whereRelation('cart', 'user_id', $userId)->sum('quantity')
                : 0);
        });
    }
}
