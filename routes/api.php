<?php

use Illuminate\Support\Facades\Route;
use SmartCityStack\WarningsNina\NinaRegions;

Route::prefix('api/v1/warning/nina')->middleware(['api', 'throttle:api'])->group(function () {
    Route::get('regions', [NinaRegions::class, 'getList']);
    Route::put('regions', [NinaRegions::class, 'update'])->middleware(['auth:api', 'can:manage-warnings']);
});
