<?php

namespace App\Providers;

use App\Models\Currency;
use App\Models\Shipment;
use App\Policies\ShipmentPolicy;
use App\Services\CurrencyService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(CurrencyService::class, function () {
            return new CurrencyService();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);
        Paginator::useTailwind();

        Gate::policy(Shipment::class, ShipmentPolicy::class);

        // Share currency & notification data across views (memoized per request)
        View::composer('*', function ($view) {
            $req = request();
            $currencyService = app(CurrencyService::class);
            $selectedCurrency = session('selected_currency', 'USD');

            if (!$req->attributes->has('_active_currencies')) {
                $req->attributes->set('_active_currencies', $currencyService->getActiveCurrencies());
            }
            $activeCurrencies = $req->attributes->get('_active_currencies');

            $unreadCount = 0;
            if (Auth::check()) {
                if (!$req->attributes->has('_unread_notifications_count')) {
                    $req->attributes->set(
                        '_unread_notifications_count',
                        Auth::user()->notifications()->whereNull('read_at')->count()
                    );
                }
                $unreadCount = $req->attributes->get('_unread_notifications_count');
            }

            $currentLocale = session('locale', config('app.locale', 'id'));

            $view->with([
                'globalCurrencies' => $activeCurrencies,
                'activeCurrencyCode' => $selectedCurrency,
                'currencyService' => $currencyService,
                'unreadNotificationsCount' => $unreadCount,
                'currentLocale' => $currentLocale,
            ]);
        });
    }
}
