<?php

namespace App\Providers;

use App\Models\unused\Advert;
use App\Observers\AdvertsObserver;
use Illuminate\Support\ServiceProvider;

class ObserversServiceProvider extends ServiceProvider
{
    public function boot()
    {
        Advert::observe(AdvertsObserver::class);
    }

    public function register()
    {
        //
    }
}
