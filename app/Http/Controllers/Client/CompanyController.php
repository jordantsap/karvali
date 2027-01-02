<?php

namespace App\Http\Controllers\Client;

use App\Models\Company;
use App\Http\Controllers\Controller;
use App\Models\CompanyType;

class CompanyController extends Controller
{
  public function index()
  {
    $companies = Company::with(['category.translations','likes','comments'])
    ->withCount(['products' => fn ($q) => $q->where('active', 1)])
    ->withTranslation()
    ->active()->paginate(8);
    $companytypes = CompanyType::withTranslation()->with('companies')->get();

      return view('companies.index', compact('companies', 'companytypes'));
  }

  public function show($slug)
  {
    $company = Company::whereTranslation('slug', $slug)
    ->with(['category.translations','likes','comments',
            'products' => fn ($q) => $q->where('active', 1)
                ->with(['translations','category.translations','activeOptionGroups'])
                ->orderBy('menu_sort_order')->orderBy('id')])
    ->firstOrFail();

    // Μενού μαγαζιού (E1): προϊόντα ομαδοποιημένα ανά κατηγορία προϊόντος.
    $menuGroups = $company->products
        ->groupBy(fn ($product) => $product->category?->id ?: 0)
        ->map(fn ($products) => [
            'title' => $products->first()->category?->title ?: __('front.other_products'),
            'products' => $products->values(),
        ])
        ->sortBy('title')->values();

    return view('companies.show', compact('company', 'menuGroups'));
  }

  public function category($slug)
    {
      $companytype = CompanyType::withTranslation()
      ->whereTranslation('slug', $slug)
      ->firstOrFail();

      $companies = $companytype->companies()
      ->with(['category.translations','likes','comments'])
      ->withCount(['products' => fn ($q) => $q->where('active', 1)])
      ->withTranslation()
      ->active()
      ->paginate(8);
      $companytypes = CompanyType::withTranslation()->with('companies')->get();

      return view('companies.category', compact('companies', 'companytype', 'companytypes'));
    }
}
