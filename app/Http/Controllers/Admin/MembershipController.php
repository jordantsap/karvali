<?php namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller; use App\Models\{Membership,Payment,Plan,User}; use Illuminate\Http\Request;
class MembershipController extends Controller{
 public function index(Request $r){$q=Membership::with(['user','plan'])->latest('end_date'); if($r->status)$q->where('status',$r->status); return view('admin.memberships.index',['memberships'=>$q->paginate(30),'payments'=>Payment::with(['user','membership.plan'])->latest()->paginate(30)]);}
 public function extend(Request $r,Membership $membership){$d=$r->validate(['days'=>'required|integer|min:1|max:3650']); $base=max(now(),\Carbon\Carbon::parse($membership->end_date)); $membership->update(['status'=>'active','end_date'=>$base->addDays($d['days'])]); return back()->with('success',__('panel.membership_extended'));}
 public function confirmPayment(Payment $payment){$payment->update(['status'=>'paid','payment_date'=>now(),'invoice_number'=>$payment->invoice_number ?: 'INV-'.now()->format('Y').'-'.str_pad($payment->id,6,'0',STR_PAD_LEFT)]); $m=$payment->membership; if($m){$days=$m->billing_period==='yearly'?365:($m->plan?->duration??30); $base=max(now(),\Carbon\Carbon::parse($m->end_date)); $m->update(['status'=>'active','end_date'=>$base->addDays($days)]);} return back()->with('success',__('panel.payment_confirmed'));}

 private function guardSuperAdmin(){abort_unless(auth()->user()?->hasRole('Super-Admin'),403);}
 private function guardTarget(User $target){$me=auth()->user(); abort_if($target->id===$me->id,403); abort_if($target->hasRole('Super-Admin'),403); abort_if($target->hasRole('Admin') && !$me->hasRole('Super-Admin'),403);}
 private function audit($action,$target){\Illuminate\Support\Facades\Log::info('admin_membership_action',['action'=>$action,'admin_id'=>auth()->id(),'target_user_id'=>$target->id??null,'target'=>$target->username??null]);}
 public function block(User $user){$this->guardSuperAdmin();$this->guardTarget($user);$user->forceFill(['active'=>0,'blocked_at'=>now()])->save();$this->audit('block_user',$user);return back()->with('success',__('panel.user_blocked'));}
 public function unblock(User $user){$this->guardSuperAdmin();$this->guardTarget($user);$user->forceFill(['active'=>1,'blocked_at'=>null])->save();$this->audit('unblock_user',$user);return back()->with('success',__('panel.user_unblocked'));}
 public function deleteUser(User $user){$this->guardSuperAdmin();$this->guardTarget($user);$this->audit('delete_user',$user);$user->memberships()->delete();$user->delete();return back()->with('success',__('panel.user_deleted'));}
 public function cancel(Membership $membership){$this->guardSuperAdmin();$membership->update(['status'=>'cancelled','cancelled_at'=>now(),'auto_renew'=>0]);if($membership->user)$this->audit('cancel_membership',$membership->user);return back()->with('success',__('panel.membership_cancelled_admin'));}
}
