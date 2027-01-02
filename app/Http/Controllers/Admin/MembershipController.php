<?php namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller; use App\Models\{Membership,Payment,Plan,User}; use App\Services\ChangeNotification;
use App\Services\DashboardFilters; use Illuminate\Http\Request;
class MembershipController extends Controller{
 public function index(Request $r){
  $filters=DashboardFilters::values($r,['search','status','plan_id','payment_status','payment_method','from','to']);
  $q=Membership::with(['user','plan.translations'])->latest('end_date');
  DashboardFilters::exact($q,$filters,['status'=>'status','plan_id'=>'plan_id']);
  DashboardFilters::dateRange($q,$filters,'end_date');
  if($filters['search']!=='') DashboardFilters::searchRelation($q,$filters,'user',['fullname','username','email']);
  $pq=Payment::with(['user','membership.plan.translations'])->latest();
  DashboardFilters::exact($pq,$filters,['payment_status'=>'status','payment_method'=>'method']);
  DashboardFilters::dateRange($pq,$filters,'payment_date');
  if($filters['search']!=='') DashboardFilters::searchRelation($pq,$filters,'user',['fullname','username','email']);
  if($filters['plan_id']!=='') $pq->whereHas('membership',fn($m)=>$m->where('plan_id',$filters['plan_id']));
  $filterFields=[
   DashboardFilters::field('search','panel.filter_search'),
   DashboardFilters::field('status','panel.status','select',['active'=>__('panel.status_active'),'pending'=>__('panel.status_pending'),'expired'=>__('panel.status_expired'),'cancelled'=>__('panel.status_cancelled')]),
   DashboardFilters::field('plan_id','panel.filter_plan','select',DashboardFilters::translatedOptions(Plan::with('translations')->orderBy('id')->get(),'name')),
   DashboardFilters::field('payment_status','panel.payment_status','select',['pending'=>__('panel.status_pending'),'paid'=>__('panel.status_paid')]),
   DashboardFilters::field('payment_method','panel.payment_method','select',['cash'=>__('panel.payment_method_cash'),'bank_transfer'=>__('panel.payment_method_bank_transfer')]),
   ...DashboardFilters::dateFields(),
  ];
  DashboardFilters::applySort($q,['date_asc'=>['end_date','asc'],'date_desc'=>['end_date','desc'],'status'=>['status','asc']]); DashboardFilters::applySort($pq,['date_asc'=>['payment_date','asc'],'date_desc'=>['payment_date','desc'],'status'=>['status','asc'],'price_asc'=>['amount','asc'],'price_desc'=>['amount','desc']]);
  return view('admin.memberships.index',['memberships'=>$q->paginate(\App\Services\DashboardFilters::perPage(30))->withQueryString(),'payments'=>$pq->paginate(\App\Services\DashboardFilters::perPage(30))->withQueryString(),'filters'=>$filters,'filterFields'=>$filterFields,'sortOptions'=>DashboardFilters::sortOptions(['newest','oldest','status','price_asc','price_desc','date_asc','date_desc']),'filterPerPageDefault'=>30]);
 }
 public function extend(Request $r,Membership $membership){$d=$r->validate(['days'=>'required|integer|min:1|max:3650']); $before=ChangeNotification::snapshot($membership); $base=max(now(),\Carbon\Carbon::parse($membership->end_date)); $membership->update(['status'=>'active','end_date'=>$base->addDays($d['days'])]); return back()->with(ChangeNotification::updated('membership',$before,$membership));}
 public function confirmPayment(Payment $payment){$before=ChangeNotification::snapshot($payment); $payment->update(['status'=>'paid','payment_date'=>now(),'invoice_number'=>$payment->invoice_number ?: 'INV-'.now()->format('Y').'-'.str_pad($payment->id,6,'0',STR_PAD_LEFT)]); $m=$payment->membership; if($m){$days=$m->billing_period==='yearly'?365:($m->plan?->duration??30); $base=max(now(),\Carbon\Carbon::parse($m->end_date)); $m->update(['status'=>'active','end_date'=>$base->addDays($days)]);} return back()->with(ChangeNotification::updated('payment',$before,$payment));}
 private function guardSuperAdmin(){abort_unless(auth()->user()?->hasRole('Super-Admin'),403);}
 private function guardTarget(User $target){$me=auth()->user(); abort_if($target->id===$me->id,403); abort_if($target->hasRole('Super-Admin'),403); abort_if($target->hasRole('Admin') && !$me->hasRole('Super-Admin'),403);}
 private function audit($action,$target){\Illuminate\Support\Facades\Log::info('admin_membership_action',['action'=>$action,'admin_id'=>auth()->id(),'target_user_id'=>$target->id??null,'target'=>$target->username??null]);}
 public function block(User $user){$this->guardSuperAdmin();$this->guardTarget($user);$before=ChangeNotification::snapshot($user);$user->forceFill(['active'=>0,'blocked_at'=>now()])->save();$this->audit('block_user',$user);return back()->with(ChangeNotification::updated('user',$before,$user));}
 public function unblock(User $user){$this->guardSuperAdmin();$this->guardTarget($user);$before=ChangeNotification::snapshot($user);$user->forceFill(['active'=>1,'blocked_at'=>null])->save();$this->audit('unblock_user',$user);return back()->with(ChangeNotification::updated('user',$before,$user));}
 public function deleteUser(User $user){$this->guardSuperAdmin();$this->guardTarget($user);$before=ChangeNotification::snapshot($user);$this->audit('delete_user',$user);$user->memberships()->delete();$user->delete();return back()->with(ChangeNotification::deleted('user',$user,$before));}
 public function cancel(Membership $membership){$this->guardSuperAdmin();$before=ChangeNotification::snapshot($membership);$membership->update(['status'=>'cancelled','cancelled_at'=>now(),'auto_renew'=>0]);if($membership->user)$this->audit('cancel_membership',$membership->user);return back()->with(ChangeNotification::updated('membership',$before,$membership));}
}
