<?php
namespace App\Services;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
class AutoTranslator {
    // Μεταφράζει κείμενο με το δωρεάν MyMemory. Αν αποτύχει, επιστρέφει το ίδιο κείμενο.
    public function translate(?string $text, string $from, string $to): ?string {
        if (!$text || $from === $to || !config('auto_translate.enabled')) return $text;
        try {
            $clean = trim(strip_tags($text));
            // Μεγάλο κείμενο: μετάφραση σε κομμάτια, όχι κόψιμο.
            $chunks = preg_split('/(?<=[.!?])\s+/u', $clean) ?: [$clean];
            $parts = []; $buffer = '';
            foreach ($chunks as $chunk) {
                while (mb_strlen($chunk) > 400) {
                    if ($buffer !== '') { $parts[] = $buffer; $buffer = ''; }
                    $parts[] = mb_substr($chunk, 0, 400);
                    $chunk = mb_substr($chunk, 400);
                }
                if (mb_strlen($buffer . ' ' . $chunk) > 400 && $buffer !== '') { $parts[] = $buffer; $buffer = $chunk; }
                else { $buffer = trim($buffer . ' ' . $chunk); }
            }
            if ($buffer !== '') $parts[] = $buffer;
            $out = [];
            foreach ($parts as $part) {
                $response = Http::timeout(8)->get('https://api.mymemory.translated.net/get', array_filter([
                    'q' => $part,
                    'langpair' => $from . '|' . $to,
                    'de' => config('auto_translate.email'),
                ]));
                $translated = $response->json('responseData.translatedText');
                if (!$translated || stripos($translated, 'MYMEMORY WARNING') !== false) return $text;
                $out[] = $translated;
            }
            return implode(' ', $out);
        } catch (\Throwable $e) {
            return $text;
        }
    }
    // Συμπληρώνει τη γλώσσα που λείπει σε ένα translatable μοντέλο.
    public function fillMissing($model): void {
        $locales = array_keys(config('translatable.locales'));
        $prop = new \ReflectionProperty($model, 'translatedAttributes');
        $prop->setAccessible(true);
        $table = $model->translations()->getRelated()->getTable();
        // Μόνο πεδία που υπάρχουν πραγματικά στον πίνακα (π.χ. room δεν έχει manager),
        // και το status δεν μεταφράζεται ποτέ.
        $attrs = array_values(array_filter($prop->getValue($model),
            fn ($a) => $a !== 'status' && Schema::hasColumn($table, $a)));
        foreach ($locales as $target) {
            $source = collect($locales)->first(fn ($l) => $l !== $target
                && $model->hasTranslation($l) && filled($model->translate($l)->{$attrs[0]} ?? null));
            if (!$source) continue;
            $translation = $model->translateOrNew($target);
            $changed = false;
            foreach ($attrs as $attr) {
                if (filled($translation->{$attr} ?? null)) continue;
                $value = $model->translate($source)->{$attr} ?? null;
                if (!filled($value)) continue;
                $translation->{$attr} = $attr === 'slug'
                    ? Str::slug($this->translate($model->translate($source)->title ?? $model->translate($source)->name ?? $value, $source, $target))
                    : $this->translate($value, $source, $target);
                $changed = true;
            }
            foreach ($attrs as $attr) {
                if (!isset($translation->{$attr})) $translation->{$attr} = '';
            }
            // Title/slug είναι μοναδικά σε όλο τον πίνακα: αν η μετάφραση
            // έδωσε το ίδιο (π.χ. όνομα), πρόσθεσε τη γλώσσα στο τέλος.
            foreach (['title', 'name', 'slug'] as $uniqueAttr) {
                if (!in_array($uniqueAttr, $attrs) || !filled($translation->{$uniqueAttr})) continue;
                $exists = $translation->newQuery()
                    ->where($uniqueAttr, $translation->{$uniqueAttr})
                    ->when($translation->exists, fn ($q) => $q->whereKeyNot($translation->getKey()))
                    ->exists();
                if ($exists) {
                    $translation->{$uniqueAttr} .= $uniqueAttr === 'slug'
                        ? '-' . $target : ' (' . strtoupper($target) . ')';
                }
            }
            if ($changed) $model->translations()->save($translation);
        }
    }
}
