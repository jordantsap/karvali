<?php

namespace App\Services;

use Illuminate\Http\Request;

/**
 * Shared simple GET filters for dashboard list pages.
 * Criteria combine with AND and never widen the caller's own-data scope:
 * controllers apply their ownership/admin scope first, then these filters.
 */
class DashboardFilters
{
    public static function values(Request $request, array $keys): array
    {
        $values = [];
        foreach ($keys as $key) {
            $value = $request->query($key);
            $values[$key] = is_scalar($value) ? trim((string) $value) : '';
        }
        return $values;
    }

    public static function any(array $filters): bool
    {
        return self::activeCount($filters) > 0;
    }

    public static function activeCount(array $filters): int
    {
        $count = 0;
        foreach ($filters as $key => $value) {
            if (in_array($key, ['sort', 'per_page', 'page'], true)) continue;
            if ($value !== '' && $value !== null) $count++;
        }
        return $count;
    }

    /** Exact-match criteria: param => column (whitelisted by controller). */
    public static function exact($query, array $filters, array $map)
    {
        foreach ($map as $param => $column) {
            if (($filters[$param] ?? '') !== '') {
                $query->where($column, $filters[$param]);
            }
        }
        return $query;
    }

    public static function active($query, array $filters, string $column = 'active')
    {
        if (($filters['active'] ?? '') !== '') {
            $query->where($column, $filters['active'] === '1' ? 1 : 0);
        }
        return $query;
    }

    public static function dateRange($query, array $filters, string $column = 'created_at')
    {
        if (!empty($filters['from'])) $query->whereDate($column, '>=', $filters['from']);
        if (!empty($filters['to'])) $query->whereDate($column, '<=', $filters['to']);
        return $query;
    }

    /** Search translated title (any locale) and/or plain columns. */
    public static function search($query, array $filters, array $columns = [], bool $translatedTitle = true)
    {
        $term = trim((string) ($filters['search'] ?? ''));
        if ($term === '') return $query;
        $like = '%' . $term . '%';
        return $query->where(function ($w) use ($like, $columns, $translatedTitle) {
            $first = true;
            if ($translatedTitle) {
                $w->whereHas('translations', fn ($t) => $t->where('title', 'like', $like));
                $first = false;
            }
            foreach ($columns as $column) {
                if ($first) { $w->where($column, 'like', $like); $first = false; }
                else $w->orWhere($column, 'like', $like);
            }
            if ($first) $w->whereRaw('1 = 0');
        });
    }

    /** Search through a relation's plain columns, e.g. user username/email. */
    public static function searchRelation($query, array $filters, string $relation, array $columns)
    {
        $term = trim((string) ($filters['search'] ?? ''));
        if ($term === '') return $query;
        $like = '%' . $term . '%';
        return $query->whereHas($relation, function ($r) use ($like, $columns) {
            $r->where(function ($w) use ($like, $columns) {
                foreach ($columns as $i => $column) {
                    $i === 0 ? $w->where($column, 'like', $like) : $w->orWhere($column, 'like', $like);
                }
            });
        });
    }

    public static function perPage(int $default = 20): int
    {
        $value = (int) request()->query('per_page', $default);
        return in_array($value, [10, 20, 50], true) ? $value : $default;
    }

    public static function sortOptions(array $keys = ['newest', 'oldest']): array
    {
        $options = [];
        foreach ($keys as $key) $options[$key] = __('panel.sort_' . $key);
        return $options;
    }

    /** Whitelisted sort; clears the controller default order only when chosen. */
    public static function applySort($query, array $extra = [])
    {
        $map = array_merge([
            'newest' => ['id', 'desc'],
            'oldest' => ['id', 'asc'],
        ], $extra);
        $sort = (string) request()->query('sort', '');
        if (!isset($map[$sort])) return $query;
        $query->getQuery()->orders = null;
        [$column, $direction] = $map[$sort];
        $query->orderBy($column, $direction);
        if ($column !== 'id') $query->orderByDesc('id');
        return $query;
    }

    public static function field(string $name, string $labelKey, string $type = 'search', array $options = []): array
    {
        return ['name' => $name, 'label' => $labelKey, 'type' => $type, 'options' => $options];
    }

    public static function activeField(): array
    {
        return self::field('active', 'panel.active', 'select', [
            '1' => __('panel.filter_yes'),
            '0' => __('panel.filter_no'),
        ]);
    }

    public static function dateFields(): array
    {
        return [
            self::field('from', 'panel.from_date', 'date'),
            self::field('to', 'panel.to_date', 'date'),
        ];
    }

    /** id => translated field options for a select (never pluck translated columns). */
    public static function translatedOptions($items, string $field = 'title'): array
    {
        $options = [];
        foreach ($items as $item) {
            $options[(string) $item->id] = TranslationFallback::value($item, $field) ?: ('#' . $item->id);
        }
        return $options;
    }

    /** id => translated title options for a select. */
    public static function titleOptions($items): array
    {
        return self::translatedOptions($items, 'title');
    }

    public static function userOptions($users): array
    {
        $options = [];
        foreach ($users as $user) {
            $options[(string) $user->id] = $user->username ?: $user->email ?: ('#' . $user->id);
        }
        return $options;
    }
}
