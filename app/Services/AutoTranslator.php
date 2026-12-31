<?php
namespace App\Services;
use App\Models\PendingTranslation;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
class AutoTranslator {
    // Μεταφράζει κείμενο με το δωρεάν MyMemory. Αν αποτύχει, επιστρέφει το ίδιο κείμενο.
    public function translate(?string $text, string $from, string $to): ?string {
        [$result] = $this->attemptTranslate($text, $from, $to);
        return $result ?? $text;
    }

    /**
     * Προσπάθεια μετάφρασης: [μετάφραση, null] σε επιτυχία,
     * [null, λόγος αποτυχίας] σε quota/σφάλμα (και γράφεται στο log).
     * Έτσι το αντίγραφο-«γεμάτο» δεν θεωρείται πια επιτυχής μετάφραση.
     */
    private function attemptTranslate(?string $text, string $from, string $to): array {
        if (!$text || $from === $to || !config('auto_translate.enabled')) return [$text, null];
        try {
            $clean = trim(strip_tags($text));
            if ($clean === '') return [$text, null];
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
                if (!$response->successful()) {
                    return $this->translationFailed($from, $to, 'HTTP ' . $response->status());
                }
                $quotaFinished = $response->json('quotaFinished');
                if ($quotaFinished === true || $quotaFinished === 'true') {
                    return $this->translationFailed($from, $to, 'MyMemory quota finished');
                }
                $responseStatus = $response->json('responseStatus');
                if ($responseStatus !== null && (int) $responseStatus !== 200) {
                    return $this->translationFailed($from, $to, 'MyMemory responseStatus ' . $responseStatus);
                }
                $translated = $response->json('responseData.translatedText');
                if (!$translated || stripos($translated, 'MYMEMORY WARNING') !== false) {
                    return $this->translationFailed($from, $to, 'MyMemory warning or empty response');
                }
                $out[] = $translated;
            }
            return [implode(' ', $out), null];
        } catch (\Throwable $e) {
            return $this->translationFailed($from, $to, $e->getMessage());
        }
    }

    private function translationFailed(string $from, string $to, string $error): array {
        Log::warning('Auto-translate failed', ['from' => $from, 'to' => $to, 'error' => $error]);
        return [null, $error];
    }

    // Τίτλοι που επαναλαμβάνονται φυσικά (επιλογές προϊόντος) δεν
    // παίρνουν επίθεμα γλώσσας· δες config/auto_translate.php.
    private function isDedupeExempt($model): bool {
        return in_array(get_class($model),
            config('auto_translate.dedupe_unique_exempt', []), true);
    }

    /**
     * Πριν την αποθήκευση: title/name/slug είναι μοναδικά σε όλο τον πίνακα
     * μεταφράσεων, οπότε ίδιο κείμενο σε el+en (π.χ. «Wifi») έσπαγε με
     * duplicate entry πριν προλάβει το saved observer. Εδώ το δεύτερο
     * αντίγραφο παίρνει επίθεμα γλώσσας: «Wifi (EN)», slug «wifi-en»,
     * με μετρητή μέχρι μοναδικό και ως προς τη βάση.
     */
    public function dedupeUniqueTranslations($model): void {
        if ($this->isDedupeExempt($model)) return;
        if (!method_exists($model, 'translations')) return;
        $prop = new \ReflectionProperty($model, 'translatedAttributes');
        $prop->setAccessible(true);
        $table = $model->translations()->getRelated()->getTable();
        $attrs = array_values(array_filter(['title', 'name', 'slug'],
            fn ($a) => in_array($a, $prop->getValue($model), true) && Schema::hasColumn($table, $a)));
        if (!$attrs) return;
        // Τα ελληνικά πρώτα: αν el+en έχουν ίδιο κείμενο, επίθεμα παίρνει
        // το en αντίγραφο, ποτέ το ελληνικό πρωτότυπο.
        $translations = collect($model->translations)
            ->sortBy(fn ($t) => ($t->locale ?? '') === 'el' ? 0 : 1)->values();
        foreach ($attrs as $attr) {
            $seen = [];
            foreach ($translations as $translation) {
                $value = $translation->{$attr} ?? null;
                if (!filled($value)) continue;
                $taken = isset($seen[$value]) || $translation->newQuery()
                    ->where($attr, $value)
                    ->when($translation->exists, fn ($q) => $q->whereKeyNot($translation->getKey()))
                    ->exists();
                if ($taken) {
                    $value = $this->uniqueCandidate($translation, $attr, $value, $seen);
                    $translation->{$attr} = $value;
                }
                $seen[$value] = true;
            }
        }
    }

    /**
     * Ίδιος έλεγχος σε επίπεδο γραμμής μετάφρασης (saving event του
     * translation μοντέλου): οι controllers που γράφουν el+en σε loop
     * και αποθηκεύουν μέσω relation παρακάμπτουν το saving του γονέα,
     * οπότε η δεύτερη γραμμή που φτάνει στη βάση παίρνει το επίθεμα.
     */
    public function dedupeTranslation($translation): void {
        if ($this->isDedupeExempt($translation)) return;
        foreach (['title', 'name', 'slug'] as $attr) {
            $value = $translation->{$attr} ?? null;
            if (!filled($value) || !Schema::hasColumn($translation->getTable(), $attr)) continue;
            $taken = $translation->newQuery()
                ->where($attr, $value)
                ->when($translation->exists, fn ($q) => $q->whereKeyNot($translation->getKey()))
                ->exists();
            if ($taken) {
                $translation->{$attr} = $this->uniqueCandidate($translation, $attr, $value);
            }
        }
    }

    // Μοναδική τιμή με επίθεμα γλώσσας. Παλιό επίθεμα αφαιρείται πρώτα,
    // ώστε να μην στοιβάζεται: «Πισίνα (EL) (EN)», slug «pisina-el-en».
    private function uniqueCandidate($translation, string $attr, string $value, array $seen = []): string {
        $locale = $translation->locale ?? 'en';
        $base = $this->stripLocaleSuffix($attr, $value);
        $n = 1;
        do {
            $suffix = $attr === 'slug'
                ? '-' . $locale . ($n > 1 ? $n : '')
                : ' (' . strtoupper($locale) . ($n > 1 ? $n : '') . ')';
            $candidate = $base . $suffix;
            $n++;
        } while (isset($seen[$candidate]) || $translation->newQuery()
            ->where($attr, $candidate)
            ->when($translation->exists, fn ($q) => $q->whereKeyNot($translation->getKey()))
            ->exists());
        return $candidate;
    }

    private function stripLocaleSuffix(string $attr, string $value): string {
        $locales = implode('|', array_map(
            fn ($l) => preg_quote($l, '/'), array_keys(config('translatable.locales', ['el', 'en']))));
        $pattern = $attr === 'slug'
            ? '/-(' . $locales . ')\d*$/i'
            : '/\s\((' . $locales . ')\d*\)$/iu';
        // Επαναληπτικά: και στοιβαγμένα επιθέματα φεύγουν όλα.
        while (preg_match($pattern, $value)) {
            $value = preg_replace($pattern, '', $value) ?? $value;
        }
        return $value;
    }

    /**
     * Συμπληρώνει τη γλώσσα που λείπει σε ένα translatable μοντέλο.
     * Σε αποτυχία μπαίνει προσωρινό αντίγραφο (για τα NOT NULL) ΚΑΙ
     * εγγραφή στο pending_translations, για επανάληψη αργότερα.
     * Με $attemptPending=false (αποθήκευση μοντέλου, κανονική σάρωση)
     * τα ήδη εκκρεμή πεδία δεν ξαναδοκιμάζονται — μόνο η εντολή
     * translations:fill-missing τα ξαναδοκιμάζει, για να μην καίγεται
     * quota σε κάθε save. Ανθρώπινη μετάφραση δεν αντικαθίσταται ποτέ.
     */
    public function fillMissing($model, bool $attemptPending = true): void {
        $locales = array_keys(config('translatable.locales'));
        $prop = new \ReflectionProperty($model, 'translatedAttributes');
        $prop->setAccessible(true);
        $table = $model->translations()->getRelated()->getTable();
        // Μόνο πεδία που υπάρχουν πραγματικά στον πίνακα (π.χ. room δεν έχει manager),
        // και το status δεν μεταφράζεται ποτέ.
        $attrs = array_values(array_filter($prop->getValue($model),
            fn ($a) => $a !== 'status' && Schema::hasColumn($table, $a)));
        if (!$attrs) return;
        $pending = $this->pendingFor($model);
        foreach ($locales as $target) {
            $pendingForTarget = $pending[$target] ?? [];
            $source = null;
            if ($attemptPending) {
                foreach ($pendingForTarget as $row) {
                    if ($row->source_locale !== $target && $model->hasTranslation($row->source_locale)) {
                        $source = $row->source_locale;
                        break;
                    }
                }
            }
            if (!$source) {
                $source = collect($locales)->first(fn ($l) => $l !== $target
                    && $model->hasTranslation($l) && filled($model->translate($l)->{$attrs[0]} ?? null));
            }
            if (!$source) continue;
            $translation = $model->translateOrNew($target);
            $changed = false;
            $ops = [];
            foreach ($attrs as $attr) {
                $current = $translation->{$attr} ?? null;
                $pendingRow = $pendingForTarget[$attr] ?? null;
                if (filled($current) && !$pendingRow) continue;
                if (filled($current) && $pendingRow && !$attemptPending) continue;
                $sourceTranslation = $model->translate($source);
                if (!$sourceTranslation) continue;
                $value = $sourceTranslation->{$attr} ?? null;
                $sourceText = $attr === 'slug'
                    ? ($sourceTranslation->title ?: $sourceTranslation->name ?: $value)
                    : $value;
                // Εκκρεμές πεδίο που άλλαξε από άνθρωπο: δικό του, δεν πειράζεται.
                if (filled($current) && $pendingRow
                    && !$this->isPlaceholder($pendingRow, $attr, $current, $value, $sourceText, $target)) {
                    $ops[$attr] = ['action' => 'clear'];
                    continue;
                }
                if (!filled($sourceText)) {
                    if ($pendingRow) $ops[$attr] = ['action' => 'clear'];
                    continue;
                }
                [$translated, $error] = $this->attemptTranslate($sourceText, $source, $target);
                if ($translated !== null) {
                    $newValue = $attr === 'slug' ? Str::slug($translated) : $translated;
                    if ($newValue !== '') {
                        if ($newValue !== $current) {
                            $translation->{$attr} = $newValue;
                            $changed = true;
                        }
                        if ($pendingRow) $ops[$attr] = ['action' => 'clear'];
                        continue;
                    }
                    $error = 'Empty slug after translation';
                }
                // Αποτυχία: προσωρινό αντίγραφο + εκκρεμότητα για επανάληψη.
                $placeholder = $attr === 'slug' ? Str::slug($sourceText) : $value;
                if ($placeholder !== $current) {
                    $translation->{$attr} = $placeholder;
                    $changed = true;
                }
                $ops[$attr] = ['action' => 'record', 'error' => $error, 'source_locale' => $source];
            }
            foreach ($attrs as $attr) {
                if (!isset($translation->{$attr})) $translation->{$attr} = '';
            }
            // Το status δεν μεταφράζεται, αλλά η στήλη μπορεί να είναι NOT NULL
            // (π.χ. plan_translations): αντίγραψέ το από την πηγή.
            if (Schema::hasColumn($table, 'status') && !filled($translation->status ?? null)) {
                $translation->status = $model->translate($source)->status ?? '';
                $changed = true;
            }
            // Title/slug είναι μοναδικά σε όλο τον πίνακα: αν η μετάφραση
            // έδωσε το ίδιο (π.χ. όνομα), πρόσθεσε τη γλώσσα στο τέλος.
            foreach (['title', 'name', 'slug'] as $uniqueAttr) {
                if ($this->isDedupeExempt($model)) break;
                if (!in_array($uniqueAttr, $attrs) || !filled($translation->{$uniqueAttr})) continue;
                // Και οι αδελφές μεταφράσεις στη μνήμη: η πηγή μπορεί να μην
                // έχει γραφτεί ακόμη στη βάση (saved πριν το saveTranslations),
                // αλλιώς το αντίγραφο έμπαινε χωρίς επίθεμα και το πρωτότυπο
                // έσπαγε μετά με duplicate entry.
                $seen = [];
                foreach ($model->translations as $sibling) {
                    if ($sibling === $translation) continue;
                    if (filled($sibling->{$uniqueAttr} ?? null)) $seen[$sibling->{$uniqueAttr}] = true;
                }
                $exists = isset($seen[$translation->{$uniqueAttr}]) || $translation->newQuery()
                    ->where($uniqueAttr, $translation->{$uniqueAttr})
                    ->when($translation->exists, fn ($q) => $q->whereKeyNot($translation->getKey()))
                    ->exists();
                if ($exists) {
                    $translation->{$uniqueAttr} = $this->uniqueCandidate(
                        $translation, $uniqueAttr, $translation->{$uniqueAttr}, $seen);
                    $changed = true;
                }
            }
            if ($changed) $model->translations()->save($translation);
            $this->applyPendingOps($model, $target, $translation, $ops);
        }
    }

    /**
     * Ξαναδοκιμάζει πρώτα τα εκκρεμή πεδία (pending_translations).
     * Επιτυχία σβήνει την εγγραφή· αποτυχία αυξάνει attempts.
     * Μόνο μοντέλα από config('auto_translate.models') αγγίζονται.
     */
    public function retryPending(): array {
        if (!Schema::hasTable('pending_translations')) {
            return ['models' => 0, 'remaining' => 0];
        }
        $allowed = array_flip(config('auto_translate.models', []));
        $rows = PendingTranslation::query()
            ->select('model_type', 'model_id')->distinct()
            ->orderBy('model_type')->orderBy('model_id')->get();
        $count = 0;
        foreach ($rows as $row) {
            if (!isset($allowed[$row->model_type])) {
                Log::warning('Auto-translate pending skipped: model not allowed', [
                    'model_type' => $row->model_type, 'model_id' => $row->model_id,
                ]);
                continue;
            }
            $class = $row->model_type;
            $model = $class::with('translations')->find($row->model_id);
            if (!$model) {
                PendingTranslation::where('model_type', $row->model_type)
                    ->where('model_id', $row->model_id)->delete();
                Log::warning('Auto-translate pending cleared: model missing', [
                    'model_type' => $row->model_type, 'model_id' => $row->model_id,
                ]);
                continue;
            }
            $this->fillMissing($model, true);
            $count++;
        }
        return ['models' => $count, 'remaining' => PendingTranslation::count()];
    }

    // Εκκρεμή πεδία του μοντέλου: [locale][field] => PendingTranslation.
    // Αν ο πίνακας δεν υπάρχει ακόμη (πριν το migrate), απλώς κανένα.
    private function pendingFor($model): array {
        if (!$model->getKey() || !Schema::hasTable('pending_translations')) return [];
        try {
            $grouped = [];
            foreach (PendingTranslation::where('model_type', get_class($model))
                ->where('model_id', $model->getKey())->get() as $row) {
                $grouped[$row->locale][$row->field] = $row;
            }
            return $grouped;
        } catch (\Throwable $e) {
            Log::warning('Auto-translate pending lookup failed', ['error' => $e->getMessage()]);
            return [];
        }
    }

    // Είναι η τιμή ακόμη το προσωρινό αντίγραφο, ή την άλλαξε άνθρωπος;
    private function isPlaceholder(PendingTranslation $row, string $attr, $current, $value, $sourceText, string $target): bool {
        if ($row->placeholder_hash) {
            return hash_equals($row->placeholder_hash, hash('sha256', (string) $current));
        }
        if ($attr === 'slug') {
            $base = Str::slug((string) $sourceText);
            return $current === $base
                || (bool) preg_match('/^' . preg_quote($base, '/') . '-' . preg_quote($target, '/') . '\d*$/', (string) $current);
        }
        if (in_array($attr, ['title', 'name'], true)) {
            return $current === $value
                || (bool) preg_match('/^' . preg_quote((string) $value, '/') . ' \(' . strtoupper($target) . '\d*\)$/u', (string) $current);
        }
        return $current === $value;
    }

    // Καταγραφή/σβήσιμο εκκρεμοτήτων μετά την αποθήκευση. Ποτέ δεν ρίχνει
    // σφάλμα προς τα έξω: η αποθήκευση του μοντέλου δεν πρέπει να σπάει.
    private function applyPendingOps($model, string $target, $translation, array $ops): void {
        if (!$ops || !Schema::hasTable('pending_translations')) return;
        foreach ($ops as $field => $op) {
            try {
                if ($op['action'] === 'clear') {
                    PendingTranslation::where('model_type', get_class($model))
                        ->where('model_id', $model->getKey())
                        ->where('locale', $target)->where('field', $field)->delete();
                    continue;
                }
                $existing = PendingTranslation::where('model_type', get_class($model))
                    ->where('model_id', $model->getKey())
                    ->where('locale', $target)->where('field', $field)->first();
                PendingTranslation::updateOrCreate(
                    ['model_type' => get_class($model), 'model_id' => $model->getKey(),
                     'locale' => $target, 'field' => $field],
                    ['source_locale' => $op['source_locale'],
                     'placeholder_hash' => hash('sha256', (string) ($translation->{$field} ?? '')),
                     'attempts' => ($existing->attempts ?? 0) + 1,
                     'last_error' => $op['error']]
                );
                Log::warning('Auto-translate pending recorded', [
                    'model_type' => get_class($model), 'model_id' => $model->getKey(),
                    'locale' => $target, 'field' => $field, 'error' => $op['error'],
                ]);
            } catch (\Throwable $e) {
                Log::warning('Auto-translate pending bookkeeping failed', [
                    'model_type' => get_class($model), 'model_id' => $model->getKey(),
                    'locale' => $target, 'field' => $field, 'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
