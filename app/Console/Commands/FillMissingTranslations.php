<?php
namespace App\Console\Commands;
use App\Services\AutoTranslator;
use Illuminate\Console\Command;
class FillMissingTranslations extends Command {
    protected $signature = 'translations:fill-missing';
    protected $description = 'Συμπληρώνει μεταφράσεις που λείπουν (el/en) με δωρεάν αυτόματη μετάφραση';
    public function handle(AutoTranslator $translator): int {
        foreach (config('auto_translate.models') as $class) {
            $count = 0;
            $class::with('translations')->chunk(50, function ($items) use ($translator, &$count) {
                foreach ($items as $item) { $translator->fillMissing($item); $count++; }
            });
            $this->info($class . ': ' . $count);
        }
        return self::SUCCESS;
    }
}
