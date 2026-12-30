<?php

namespace App\Providers;

use App\Helpers\CarbonMixin;
use Carbon\CarbonImmutable;
use Illuminate\Cache\NullStore;
use Illuminate\Http\Request;
//use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot(Request $request): void
    {
        Schema::defaultStringLength(191);
        // Αυτόματη συμπλήρωση γλώσσας που λείπει σε κάθε αποθήκευση.
        foreach (config('auto_translate.models', []) as $modelClass) {
            // false: εκκρεμή από quota δεν ξαναδοκιμάζονται σε κάθε save,
            // μόνο με php artisan translations:fill-missing.
            // Πριν την αποθήκευση: ίδιο title/slug σε el+en παίρνει επίθεμα
            // γλώσσας, αλλιώς duplicate entry στα unique πεδία.
            $modelClass::saving(fn ($model) => app(\App\Services\AutoTranslator::class)->dedupeUniqueTranslations($model));
            $modelClass::saved(fn ($model) => app(\App\Services\AutoTranslator::class)->fillMissing($model, false));
            // Και σε επίπεδο γραμμής μετάφρασης: controllers που γράφουν
            // el+en σε loop αποθηκεύουν μέσω relation και παρακάμπτουν
            // το saving του γονέα.
            $translationClass = get_class((new $modelClass)->translations()->getRelated());
            $translationClass::saving(fn ($translation) => app(\App\Services\AutoTranslator::class)->dedupeTranslation($translation));
        }
        if($request->segment(1)) {
            app()->setLocale($request->segment(1));
        }

        // \URL::forceScheme('https');

        // disable caching
//        Cache::extend( 'none', function( $app ) {
//            return Cache::repository( new NullStore );
//        } );
    }
}
