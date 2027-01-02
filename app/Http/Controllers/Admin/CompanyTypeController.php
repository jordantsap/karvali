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
        $request->validate(['el.title' => 'required|string|max:255', 'en.title' => 'nullable|string|max:255']);
        $companyType = new CompanyType();
        foreach (['el', 'en'] as $locale) {
            $title = $request->input($locale . '.title');
            if ($title) {
                $companyType->translateOrNew($locale)->title = $title;
                $companyType->translateOrNew($locale)->slug = \Illuminate\Support\Str::slug($title);
            }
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
