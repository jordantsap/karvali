<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * One notification road for the whole site: session message + alert-type,
 * rendered as a centered toastr in the dashboard layout and the front footer.
 * Messages state the exact change the user made, never generic "saved".
 */
class ChangeNotification
{
    private const SKIP = [
        'id', 'created_at', 'updated_at', 'deleted_at', 'remember_token',
        'password', 'password_confirmation', 'current_password', 'new_password',
        'api_token', 'token', 'secret', 'client_secret',
    ];

    private const HIDE_VALUE = [
        'description', 'meta_description', 'meta_keywords', 'content', 'body',
        'image', 'image1', 'image2', 'image3', 'photo', 'avatar', 'logo',
        'header', 'file', 'iban', 'bank_iban', 'beneficiary', 'bank_name', 'ingredients', 'opening_hours', 'closed_days', 'allergens',
    ];

    private const MONEY = [
        'price', 'minimum_order', 'price_delta', 'amount_paid', 'setup_fee',
        'monthly_price', 'yearly_price', 'total', 'billing_total', 'discount_price', 'delivery_fee', 'free_delivery_threshold',
    ];

    public static function payload(string $message, string $type = 'success'): array
    {
        return ['message' => $message, 'alert-type' => $type];
    }

    public static function flash(string $message, string $type = 'success'): void
    {
        session()->flash('message', $message);
        session()->flash('alert-type', $type);
    }

    /** Snapshot comparable attributes + el/en translations before an update/delete. */
    public static function snapshot($model): array
    {
        if (!$model instanceof Model) {
            return is_array($model) ? $model : [];
        }
        $data = $model->getAttributes();
        if (method_exists($model, 'translations')) {
            try {
                foreach ($model->translations()->get() as $translation) {
                    $locale = $translation->locale ?? 'el';
                    foreach ($translation->getAttributes() as $key => $value) {
                        if (in_array($key, ['id', 'created_at', 'updated_at', 'locale'], true)) {
                            continue;
                        }
                        if (Str::endsWith($key, '_id')) {
                            continue;
                        }
                        $data[$key . '_' . $locale] = $value;
                    }
                }
            } catch (\Throwable $e) {
                // No translation table/relation: attributes alone still diff.
            }
        }
        return $data;
    }

    public static function nameOf($model, ?array $snapshot = null): string
    {
        $data = $snapshot ?: ($model instanceof Model ? self::snapshot($model) : []);
        $locale = app()->getLocale();
        foreach (['title_' . $locale, 'name_' . $locale, 'title_el', 'name_el',
                  'title_en', 'name_en', 'title', 'name', 'fullname', 'username',
                  'email', 'sku'] as $key) {
            if (!empty($data[$key])) {
                return self::truncate((string) $data[$key], 80);
            }
        }
        if ($model instanceof Model && $model->getKey()) {
            return '#' . $model->getKey();
        }
        return '#' . ($data['id'] ?? '');
    }

    public static function created(string $entity, $model, array $fields = []): array
    {
        $data = self::snapshot($model);
        $details = [];
        foreach ($fields as $field) {
            if (array_key_exists($field, $data) && $data[$field] !== null && $data[$field] !== '') {
                $details[] = self::fieldLabel($field) . ' ' . self::format($field, $data[$field]);
            }
        }
        $message = $details
            ? __('notifications.created_details', [
                'entity' => self::entityLabel($entity),
                'name' => self::nameOf($model, $data),
                'details' => implode(', ', $details),
            ])
            : __('notifications.created', [
                'entity' => self::entityLabel($entity),
                'name' => self::nameOf($model, $data),
            ]);
        return self::payload($message);
    }

    public static function updated(string $entity, array $before, $model, ?array $fields = null): array
    {
        $after = self::snapshot($model);
        $details = self::diff($before, $after, $fields);
        $name = self::nameOf($model, $after) ?: self::nameOf(null, $before);
        if (!$details) {
            return self::payload(__('notifications.no_changes', [
                'entity' => self::entityLabel($entity), 'name' => $name,
            ]), 'info');
        }
        return self::payload(__('notifications.updated', [
            'entity' => self::entityLabel($entity), 'name' => $name,
            'details' => implode(', ', $details),
        ]));
    }

    public static function deleted(string $entity, $model, ?array $before = null): array
    {
        $data = $before ?: self::snapshot($model);
        return self::payload(__('notifications.deleted', [
            'entity' => self::entityLabel($entity),
            'name' => self::nameOf($model, $data),
        ]));
    }

    /** Generic exact change for settings arrays: before/after key => value. */
    public static function changed(string $name, array $before, array $after, ?array $fields = null): array
    {
        $details = self::diff($before, $after, $fields);
        if (!$details) {
            return self::payload(__('notifications.no_changes_named', ['name' => $name]), 'info');
        }
        return self::payload(__('notifications.changed', [
            'name' => $name, 'details' => implode(', ', $details),
        ]));
    }

    public static function diff(array $before, array $after, ?array $fields = null): array
    {
        $keys = $fields ?: array_unique(array_merge(array_keys($before), array_keys($after)));
        $details = [];
        foreach ($keys as $index => $field) {
            $base = preg_replace('/_(el|en)$/', '', $field);
            if (in_array($field, self::SKIP, true) || in_array($base, self::SKIP, true)) {
                continue;
            }
            if ($fields === null && Str::endsWith($field, '_id')) {
                continue;
            }
            $old = $before[$field] ?? null;
            $new = $after[$field] ?? null;
            if (self::same($old, $new)) {
                continue;
            }
            $label = self::fieldLabel($field);
            // Exact means every changed field is named. Money/status/title
            // changes come first so the important change is visible at once;
            // hidden-value fields are named last without leaking their value.
            $priority = in_array($base, self::MONEY, true) ? 0
                : (in_array($base, ['status', 'payment_status', 'active', 'is_active', 'sold_out', 'orders_open'], true) ? 1
                : (in_array($base, ['title', 'name', 'fullname', 'username', 'email', 'sku'], true) ? 2
                : (in_array($base, self::HIDE_VALUE, true) ? 4 : 3)));
            if (in_array($base, self::HIDE_VALUE, true)) {
                $text = __($old === null || $old === ''
                    ? 'notifications.field_added'
                    : ($new === null || $new === ''
                        ? 'notifications.field_removed'
                        : 'notifications.field_changed'), ['field' => $label]);
            } else {
                $text = $label . ' ' . self::format($base, $old) . ' → ' . self::format($base, $new);
            }
            $details[] = ['priority' => $priority, 'index' => $index, 'text' => $text];
        }
        usort($details, fn ($a, $b) => [$a['priority'], $a['index']] <=> [$b['priority'], $b['index']]);
        return array_column($details, 'text');
    }

    private static function same($old, $new): bool
    {
        if ($old === null || $old === '') {
            return $new === null || $new === '';
        }
        if (is_numeric($old) && is_numeric($new)) {
            return abs((float) $old - (float) $new) < 0.000001;
        }
        return (string) $old === (string) $new;
    }

    private static function format(string $field, $value): string
    {
        if ($value === null || $value === '') {
            return __('notifications.empty');
        }
        if (is_bool($value) || in_array($field, ['active', 'is_active', 'sold_out', 'orders_open',
                'is_required', 'is_default', 'auto_renew', 'featured', 'per_night', 'holiday_mode', 'delivery_enabled', 'pickup_enabled', 'payment_cash', 'payment_card', 'payment_pos', 'payment_bank_transfer'], true)) {
            return $value ? __('notifications.yes') : __('notifications.no');
        }
        if (is_array($value)) {
            return self::truncate(implode(', ', array_map('strval', $value)), 80);
        }
        if (in_array($field, self::MONEY, true) && is_numeric($value)) {
            return number_format((float) $value, 2) . '€';
        }
        if (is_numeric($value) && str_contains((string) $value, '.')) {
            return rtrim(rtrim(number_format((float) $value, 2), '0'), '.');
        }
        return self::truncate((string) $value, 60);
    }

    private static function entityLabel(string $entity): string
    {
        $key = 'notifications.entities.' . $entity;
        $label = __($key);
        return $label === $key ? str_replace('_', ' ', $entity) : $label;
    }

    private static function fieldLabel(string $field): string
    {
        $locale = null;
        if (preg_match('/^(.*)_(el|en)$/', $field, $m)) {
            $field = $m[1];
            $locale = strtoupper($m[2]);
        }
        $key = 'notifications.fields.' . $field;
        $label = __($key);
        if ($label === $key) {
            $label = str_replace('_', ' ', $field);
        }
        return $locale ? $label . ' (' . $locale . ')' : $label;
    }

    private static function truncate(string $value, int $length): string
    {
        $value = trim(preg_replace('/\s+/', ' ', strip_tags($value)));
        return Str::limit($value, $length);
    }
}
