<?php

namespace App\Http\Controllers\Admin;

use App\Services\ChangeNotification;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\CompanyType;

class CompanyTypeController extends Controller
{
    public function index()
    {
        $companyTypes = CompanyType::withTranslation()

        // ->where('user_id', auth()->user()->id)

            ->orderBy('created_at', 'desc')->get();

        return view('admin.company-types.index',compact('companyTypes'));

    }

    public function create()
    {
        return view('admin.company-types.create');
    }
    public function store(Request $request)
    {
        $companyType = new CompanyType();

        foreach (config('translatable.locales') as $locale => $lang) {
            $companyType->translateOrNew($locale)->title = $request->{$locale}['title'];
        }

        $companyType->save();

        $notification = ChangeNotification::created('company_type', $companyType, []);

        return redirect(route('admin.company-types.index'))->with($notification);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return
     */
    public function destroy($id)
    {
        $companyType = \App\Models\CompanyType::find($id); $beforeNotification = ChangeNotification::snapshot($companyType);
        //   $ this->authorize('delete-products', 'App\Product');
        CompanyType::where('id',$id)->delete();
        $notification = ChangeNotification::deleted('company_type', $companyType, $beforeNotification ?? null);
        return redirect(route('admin.company-types.index'))->with($notification);
    }
}
