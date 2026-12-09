<?php

namespace SmartCityStack\WarningsNina;

use App\Services\SourceRegistry;
use App\Services\Warnings\WarningSource;
use Illuminate\Support\ServiceProvider;

class NinaServiceProvider extends ServiceProvider
{
    public function boot(SourceRegistry $sources): void
    {
        $sources->register(WarningSource::class, 'nina', NinaWarningSource::class);
        $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
    }
}
