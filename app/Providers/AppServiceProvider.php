<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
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
        Gate::define('administrar', fn ($u) => $u->admin() && ! $u->suspenso);
        Gate::define('participar', fn ($u) => ! $u->admin() && ! $u->suspenso);
        Gate::define('orcamentos', fn ($u) => $u->freelancer() && ! $u->suspenso);
        view()->composer('mercado.*', fn ($v) => $v->with('eu', auth()->user()));
        Blade::directive('brl', fn ($s) => "<?php echo \App\Services\Orcamento::reais($s); ?>");
    }
}
