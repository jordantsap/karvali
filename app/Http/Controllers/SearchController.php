<?php

namespace App\Http\Controllers;

use App\Models\Accommodation;
use App\Models\Company;
use App\Models\Event;
use App\Models\Group;
use App\Models\Post;
use App\Models\Product;
use App\Models\Room;
use App\Models\Translations\CompanyTranslation;
use App\Models\Translations\ProductTranslation;
use App\Models\Venue;
use App\Services\TranslationFallback;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use ProtoneMedia\LaravelCrossEloquentSearch\Search;

class SearchController extends Controller
{
    public function getresults(Request $request)
    {
        $query = $request->input('query');

        if (!$request->input('query')) {
            $notification = [
                'message' => 'Notice! <br><hr>Nothing found here, search better this time',
                'alert-type' => 'danger',
            ];
            return redirect()->back()->with($notification);
        }

        $results = Search::new()
            ->add(ProductTranslation::class, 'title')
            ->add(CompanyTranslation::class, 'title')
            ->includeModelType()
            ->paginate(10)
            ->search($query);

        return view('searchresults', compact('results', 'query'));
    }

    /**
     * Homepage live search: public, active items only.
     * Private/admin/owner-only records are never searched here.
     */
    public function suggestions(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('query', $request->query('q', '')));
        if (mb_strlen($term) < 2) {
            return response()->json(['query' => $term, 'total' => 0, 'groups' => []]);
        }

        $like = '%' . addcslashes($term, '%_\\') . '%';
        $types = [
            'products' => [Product::class, 'front.product'],
            'companies' => [Company::class, 'front.company'],
            'accommodations' => [Accommodation::class, 'front.accommodation.show'],
            'rooms' => [Room::class, 'front.room.show'],
            'events' => [Event::class, 'front.event.show'],
            'posts' => [Post::class, 'front.news.show'],
            'venues' => [Venue::class, 'front.venue.show'],
            'groups' => [Group::class, 'front.group'],
        ];

        $groups = [];
        $total = 0;
        foreach ($types as $type => [$model, $route]) {
            $query = $model::query()
                ->where('active', 1)
                ->with('translations')
                ->whereHas('translations', fn ($t) => $t->where('title', 'like', $like));

            if ($type === 'products') {
                $query->with('company.translations')
                    ->whereHas('company', fn ($c) => $c->where('active', 1));
            } elseif ($type === 'rooms') {
                $query->with('accommodation.translations')
                    ->whereHas('accommodation', fn ($a) => $a->where('active', 1));
            } elseif ($type === 'events') {
                $query->where(function ($w) {
                    $w->where(function ($x) {
                        $x->whereNull('venue_id')
                            ->orWhereHas('venue', fn ($v) => $v->where('active', 1));
                    })->where(function ($x) {
                        $x->whereNull('group_id')
                            ->orWhereHas('group', fn ($g) => $g->where('active', 1));
                    });
                });
            }

            $count = (clone $query)->count();
            if ($count === 0) {
                continue;
            }

            $items = [];
            foreach ($query->orderByDesc('id')->limit(5)->get() as $item) {
                $title = TranslationFallback::value($item, 'title');
                $slug = TranslationFallback::value($item, 'slug');
                if ($title === '' || $slug === '') {
                    continue;
                }
                $items[] = [
                    'title' => $title,
                    'subtitle' => $this->subtitle($type, $item),
                    'image' => $this->image($item),
                    'url' => route($route, $slug),
                ];
            }
            if (!$items) {
                continue;
            }

            $groups[] = [
                'type' => $type,
                'label' => __('front.search_type_' . $type),
                'count' => $count,
                'items' => $items,
            ];
            $total += $count;
        }

        return response()->json([
            'query' => $term,
            'total' => $total,
            'groups' => $groups,
        ]);
    }

    private function subtitle(string $type, $item): string
    {
        switch ($type) {
            case 'products':
                $shop = $item->company ? TranslationFallback::value($item->company, 'title') : '';
                $price = number_format((float) $item->effectivePrice(), 2) . ' €';
                return trim($shop . ($shop ? ' · ' : '') . $price);
            case 'companies':
                return trim((string) ($item->area ?: $item->address ?: ''));
            case 'rooms':
                $stay = $item->accommodation ? TranslationFallback::value($item->accommodation, 'title') : '';
                $price = $item->price !== null
                    ? number_format((float) $item->price, 2) . ' ' . __('front.search_per_night')
                    : '';
                return trim($stay . ($stay && $price ? ' · ' : '') . $price);
            case 'events':
                return $item->start_date ? (string) $item->start_date : '';
            default:
                return '';
        }
    }

    private function image($item): ?string
    {
        foreach (['logo', 'image1', 'image', 'header'] as $field) {
            $value = trim((string) ($item->{$field} ?? ''));
            if ($value === '') {
                continue;
            }
            if (preg_match('#^https?://#i', $value)) {
                return $value;
            }
            // Bare filenames have inconsistent folders per old view; skip them
            // instead of showing a broken thumbnail.
            if (strpos($value, '/') !== false) {
                return asset(ltrim($value, '/'));
            }
        }
        return null;
    }
}
