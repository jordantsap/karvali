<?php
namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Concerns\HandlesEfoodImages;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyType;
use App\Services\ChangeNotification;
use App\Services\MembershipCapabilities;
use App\Services\EfoodFields;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:Company/Products Owner');
    }

    use HandlesEfoodImages;

    public function index()
    {
        $companies = Company::where('user_id', auth()->id())->withTranslation()->paginate();
        return view('auth.companies.index', compact('companies'));
    }

    public function create()
    {
        if ($block = MembershipCapabilities::limitBlock(auth()->user(), 'shops')) return $block;
        $companytypes = CompanyType::withTranslation()->get();
        $company = null;
        return view('auth.companies.create', compact('companytypes', 'company'));
    }

    public function store(Request $request)
    {
        if ($block = MembershipCapabilities::limitBlock(auth()->user(), 'shops')) return $block;
        $request->validate(EfoodFields::companyRules(true));
        $company = new Company();
        EfoodFields::fillCompany($company, $request);
        $company->user_id = auth()->id();
        $company->save();
        $this->saveEfoodImages($company, $request, 'companies');
        $company->save();
        return redirect(route('owner.companies.show', $company->id))
            ->with(ChangeNotification::created('company', $company, ['active', 'email', 'delivery_enabled', 'pickup_enabled', 'minimum_order', 'delivery_fee']));
    }

    public function show(Company $company)
    {
        $this->authorizeOwnership($company->user_id);
        $company->load(['translations', 'category.translations']);
        $companytypes = CompanyType::withTranslation()->first();
        return view('auth.companies.company', compact('company', 'companytypes'));
    }

    public function edit(Company $company)
    {
        $this->authorizeOwnership($company->user_id);
        $company->load('translations');
        $categories = CompanyType::withTranslation()->get();
        return view('auth.companies.edit', compact('company', 'categories'));
    }

    public function update(Request $request, Company $company)
    {
        $before = ChangeNotification::snapshot($company);
        $this->authorizeOwnership($company->user_id);
        $request->validate(EfoodFields::companyRules(false));
        EfoodFields::fillCompany($company, $request);
        $company->save();
        $this->saveEfoodImages($company, $request, 'companies', true);
        $company->save();
        return redirect(route('owner.companies.show', $company->id))
            ->with(ChangeNotification::updated('company', $before, $company));
    }

    public function destroy(Company $company)
    {
        $before = ChangeNotification::snapshot($company);
        $this->authorizeOwnership($company->user_id);
        $company->delete();
        return redirect(route('owner.companies.index'))
            ->with(ChangeNotification::deleted('company', $company, $before));
    }
}
