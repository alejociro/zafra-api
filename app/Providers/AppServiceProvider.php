<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Las fechas son inmutables: una foto (tasa congelada, fecha de venta) no debe
        // poder mutarse por accidente al pasarla a otro método.
        Date::use(\Carbon\CarbonImmutable::class);

        // Fuera de producción, cualquier lazy loading, asignación masiva no declarada o
        // acceso a un atributo inexistente revienta en vez de fallar en silencio.
        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
