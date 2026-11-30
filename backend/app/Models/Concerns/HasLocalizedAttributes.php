<?php

namespace App\Models\Concerns;

/**
 * Bilingual columns are stored as `{field}_en` / `{field}_ar`.
 * `$model->tr('title')` returns the value for the current app locale, falling back to English.
 */
trait HasLocalizedAttributes
{
    public function tr(string $field, ?string $locale = null): mixed
    {
        $locale ??= app()->getLocale();
        $value = $this->getAttribute("{$field}_{$locale}");

        return filled($value) ? $value : $this->getAttribute("{$field}_en");
    }
}
