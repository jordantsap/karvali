<?php

namespace App\Services;

/**
 * Read a translated field without assuming the current locale exists.
 *
 * Owner forms require Greek and may leave English empty. The translatable
 * magic accessor can therefore fail in the English locale when it tries to
 * read a missing fallback translation. Admin read-only pages use this helper
 * so Greek-only owner data remains visible instead of returning a 500.
 */
class TranslationFallback
{
    public static function value($model, string $field): string
    {
        if (!$model || !method_exists($model, 'translate')) {
            return '';
        }

        $locales = array_values(array_unique([
            app()->getLocale(),
            'el',
            'en',
        ]));

        foreach ($locales as $locale) {
            $translation = $model->translate($locale, false);
            $value = $translation ? $translation->{$field} : null;
            if ($value !== null && $value !== '') {
                return (string) $value;
            }
        }

        $translations = $model->relationLoaded('translations')
            ? $model->translations
            : $model->translations()->get();

        foreach ($translations as $translation) {
            $value = $translation->{$field};
            if ($value !== null && $value !== '') {
                return (string) $value;
            }
        }

        return '';
    }
}
