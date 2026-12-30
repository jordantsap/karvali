<?php
namespace App\Console\Commands;
use App\Services\AutoTranslator;
use Illuminate\Console\Command;
class FillMissingTranslations extends Command {
    protected $signature = 'translations:fill-missing';
    protected $description = 'Συμπληρώνει μεταφράσεις που λείπουν (el/en) με δωρεάν αυτόματη μετάφραση';
    public function handle(AutoTranslator $translator): int {
        // Πρώτα τα εκκρεμή από προηγούμενες αποτυχίες (quota/σφάλμα):
        // επιτυχία τα σβήνει, αποτυχία μένει για την επόμενη φορά.
        $retry = $translator->retryPending();
        $this->info('Pending translations: ' . $retry['models'] . ' models retried, '
            . $retry['remaining'] . ' fields still pending');
        foreach (config('auto_translate.models') as $class) {
            $count = 0;
            $class::with('translations')->chunk(50, function ($items) use ($translator, &$count) {
                // false: τα εκκρεμή μόλις δοκιμάστηκαν, μην καίμε quota ξανά.
                foreach ($items as $item) { $translator->fillMissing($item, false); $count++; }
            });
            $this->info($class . ': ' . $count);
        }
        return self::SUCCESS;
    }
}
