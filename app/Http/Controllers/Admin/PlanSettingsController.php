<?php
namespace App\Http\Controllers\Admin;
use App\Services\ChangeNotification;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class PlanSettingsController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->hasRole('Super-Admin'), 403);
        return view('admin.plans.settings', ['plans' => Plan::with('translations')->orderBy('sort_order')->orderBy('price')->get()]);
    }
    public function update(Request $r)
    {
        abort_unless(auth()->user()->hasRole('Super-Admin'), 403);
        $rules = [
            'plans'=>'required|array','plans.*.price'=>'required|numeric|min:0','plans.*.yearly_price'=>'nullable|numeric|min:0',
            'plans.*.duration'=>'required|integer|min:1|max:3660','plans.*.yearly_duration'=>'nullable|integer|min:1|max:3660',
            'plans.*.trial_days'=>'nullable|integer|min:0|max:366','plans.*.setup_fee'=>'nullable|numeric|min:0',
            'plans.*.vat_percent'=>'nullable|numeric|min:0|max:100',
            'plans.*.commission_products'=>'required|numeric|min:0|max:100','plans.*.commission_rooms'=>'required|numeric|min:0|max:100',
            'plans.*.limit_shops'=>'nullable|integer|min:0','plans.*.limit_products'=>'nullable|integer|min:0',
            'plans.*.limit_rooms'=>'nullable|integer|min:0','plans.*.limit_events'=>'nullable|integer|min:0',
            'plans.*.featured_order'=>'nullable|integer|min:0','plans.*.sort_order'=>'nullable|integer|min:0',
            'plans.*.founding_discount_percent'=>'nullable|integer|min:0|max:100','plans.*.founding_discount_months'=>'nullable|integer|min:0|max:120',
            'plans.*.grace_days'=>'nullable|integer|min:0|max:366',
            'plans.*.payment_methods'=>'nullable|array','plans.*.payment_methods.*'=>'in:cash,bank_transfer,deposit_transfer,card',
            'plans.*.translations'=>'nullable|array','plans.*.translations.*.name'=>'nullable|string|max:255',
            'plans.*.translations.*.slug'=>'nullable|string|max:255|alpha_dash','plans.*.translations.*.status'=>'nullable|string|max:50',
            'plans.*.translations.*.description'=>'nullable|string|max:5000','plans.*.translations.*.badge_text'=>'nullable|string|max:100',
        ];
        foreach ((array)$r->input('plans',[]) as $id=>$v) {
            $plan = Plan::with('translations')->find($id); if (!$plan) continue;
            foreach (['el','en'] as $loc) {
                $rules["plans.$id.translations.$loc.slug"] = ['nullable','string','max:255','alpha_dash', Rule::unique('plan_translations','slug')->ignore($plan->translate($loc)?->id)];
            }
        }
        $data = $r->validate($rules);
        $notificationDetails = [];
        foreach ($data['plans'] as $id=>$v) {
            $plan = Plan::find($id); if (!$plan) continue;
            $beforeNotification = ChangeNotification::snapshot($plan);
            $translations = $v['translations'] ?? []; unset($v['translations']);
            foreach (['featured','is_active','prices_include_vat','auto_renew_available'] as $b) $v[$b] = !empty($r->input("plans.$id.$b"));
            $v['payment_methods'] = $r->input("plans.$id.payment_methods", []);
            foreach (['limit_shops','limit_products','limit_rooms','limit_events','yearly_price'] as $k) if (($v[$k]??null)==='') $v[$k]=null;
            foreach (['yearly_duration'=>365,'trial_days'=>0,'setup_fee'=>0,'vat_percent'=>24,'sort_order'=>0] as $k=>$def) if (!isset($v[$k])||$v[$k]==='') $v[$k]=$def;
            $plan->fill($v);
            foreach (['el','en'] as $loc) {
                if (empty($translations[$loc])) continue;
                $t = $plan->translateOrNew($loc);
                foreach (['name','slug','status','description','badge_text'] as $f) {
                    if (!array_key_exists($f,$translations[$loc])) continue;
                    if ($translations[$loc][$f] !== null && $translations[$loc][$f] !== '') $t->$f = $translations[$loc][$f];
                    elseif ($f==='badge_text') $t->$f = null;
                }
            }
            $plan->save();
            $planDetails = ChangeNotification::diff($beforeNotification, ChangeNotification::snapshot($plan));
            if ($planDetails) $notificationDetails[] = ChangeNotification::nameOf($plan) . ': ' . implode(', ', $planDetails);
        }
        return back()->with($notificationDetails
            ? ChangeNotification::payload(__('notifications.changed', ['name' => __('notifications.entities.plan'), 'details' => implode('; ', $notificationDetails)]))
            : ChangeNotification::payload(__('notifications.no_changes_named', ['name' => __('notifications.entities.plan')]), 'info'));
    }
}
