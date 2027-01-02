<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesEfoodImages;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyType;
use App\Services\ChangeNotification;
use App\Services\DashboardFilters;
use App\Models\User;
use App\Services\EfoodFields;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    use HandlesEfoodImages;

    public function __construct()
    {
        $this->forbidAdminOwnerItemBeforeValidation();
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()->hasAnyRole(['Super-Admin', 'Admin']), 403);
    }

    public function index(Request $request)
    {
        $this->authorizeAdmin();
        $filters = DashboardFilters::values($request, ['search', 'company_type', 'active', 'user_id', 'delivery_enabled', 'pickup_enabled', 'from', 'to']);
        $query = Company::with(['translations', 'category.translations', 'user']);
        DashboardFilters::search($query, $filters, ['email', 'telephone', 'area']);
        DashboardFilters::active($query, $filters);
        DashboardFilters::exact($query, $filters, ['company_type' => 'company_type', 'user_id' => 'user_id', 'delivery_enabled' => 'delivery_enabled', 'pickup_enabled' => 'pickup_enabled']);
        DashboardFilters::dateRange($query, $filters);
        \App\Services\DashboardFilters::applySort($query);
        $companies = $query->orderByDesc('id')->paginate(\App\Services\DashboardFilters::perPage())->withQueryString();
        $companytypes = CompanyType::with('translations')->get();
        $filterFields = [
            DashboardFilters::field('search', 'panel.filter_search'),
            DashboardFilters::field('company_type', 'panel.filter_category', 'select', DashboardFilters::titleOptions($companytypes)),
            DashboardFilters::activeField(),
            DashboardFilters::field('user_id', 'panel.owner', 'select', DashboardFilters::userOptions(User::orderBy('username')->get())),
            DashboardFilters::field('delivery_enabled', 'panel.filter_delivery', 'select', ['1' => __('panel.filter_yes'), '0' => __('panel.filter_no')]),
            DashboardFilters::field('pickup_enabled', 'panel.filter_pickup', 'select', ['1' => __('panel.filter_yes'), '0' => __('panel.filter_no')]),
            ...DashboardFilters::dateFields(),
        ];
        return view('admin.companies.index', compact('companies', 'companytypes', 'filters', 'filterFields'));
    }

    public function create()
    {
        $this->forbidAdminOwnerItem();
        $this->authorizeAdmin();
        $companytypes = CompanyType::with('translations')->get();
        $company = null;
        return view('admin.companies.create', compact('companytypes', 'company'));
    }

    public function store(Request $request)
    {
        $this->forbidAdminOwnerItem();
        $this->authorizeAdmin();
        $request->validate(EfoodFields::companyRules(true));
        $company = new Company();
        EfoodFields::fillCompany($company, $request);
        $company->user_id = auth()->id();
        $company->save();
        $this->saveEfoodImages($company, $request, 'companies');
        $company->save();
        return redirect(route('admin.companies.show', $company->id))
            ->with(ChangeNotification::created('company', $company, ['active', 'email', 'delivery_enabled', 'pickup_enabled', 'minimum_order', 'delivery_fee']));
    }

    public function edit($id)
    {
        $this->forbidAdminOwnerItem();
        $this->authorizeAdmin();
        $company = Company::with('translations')->findOrFail($id);
        $categories = CompanyType::withTranslation()->get();
        return view('admin.companies.edit', compact('company', 'categories'));
    }

    public function update(Request $request, $id)
    {
        $this->forbidAdminOwnerItem();
        $this->authorizeAdmin();
        $company = Company::findOrFail($id);
        $before = ChangeNotification::snapshot($company);
        $request->validate(EfoodFields::companyRules(false));
        EfoodFields::fillCompany($company, $request);
        // Ο Admin δεν κλέβει ιδιοκτησία: user_id μένει του ιδιοκτήτη.
        $company->save();
        $this->saveEfoodImages($company, $request, 'companies', true);
        $company->save();
        return redirect(route('admin.companies.show', $company->id))
            ->with(ChangeNotification::updated('company', $before, $company));
    }

    public function show($id)
    {
        $this->authorizeAdmin();
        $company = Company::with(['translations', 'category.translations'])->findOrFail($id);
        return view('admin.companies.company', compact('company'));
    }

    public function destroy($id)
    {
        $this->authorizeAdmin();
        $company = Company::findOrFail($id);
        $before = ChangeNotification::snapshot($company);
        $company->delete();
        return back()->with(ChangeNotification::deleted('company', $company, $before));
    }
}
