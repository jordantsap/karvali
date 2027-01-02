<?php
namespace App\Http\Controllers\Owner;
use App\Services\ChangeNotification;
use App\Services\DashboardFilters;
use App\Http\Controllers\Controller;
use App\Mail\OrderStatusChanged;
use App\Models\{Company,Order,Product};
use App\Services\SafeMailer;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
class ProOrderController extends Controller {
    public function __construct()
    {
        $this->middleware('role:Company/Products Owner');
    }

 private function companies(){return Company::where('user_id',auth()->id())->with('products')->get();}
 private function own(Order $o){$this->authorizeOwnership($o->company?->user_id);}
 public function index(Request $request){ $companies=$this->companies(); $filters=DashboardFilters::values($request,['search','status','company_id']); $q=$this->ordersQuery(); DashboardFilters::exact($q,$filters,['status'=>'status','company_id'=>'company_id']); if($filters['search']!==''){ $like='%'.$filters['search'].'%'; $q->where(fn($w)=>$w->where('billing_name','like',$like)->orWhere('billing_email','like',$like)->orWhere('billing_phone','like',$like)); } $q->latest(); DashboardFilters::applySort($q,['status'=>['status','asc'],'price_asc'=>['billing_total','asc'],'price_desc'=>['billing_total','desc'],'date_asc'=>['created_at','asc'],'date_desc'=>['created_at','desc']]); $orders=$q->limit(DashboardFilters::perPage(50))->get(); $filterFields=[DashboardFilters::field('search','panel.filter_search'),DashboardFilters::field('status','panel.status','select',collect(Order::STATUSES)->mapWithKeys(fn($st)=>[$st=>\App\Services\StatusLabels::orderStatus($st)])->all()),DashboardFilters::field('company_id','panel.company','select',DashboardFilters::titleOptions($companies))]; $sortOptions=DashboardFilters::sortOptions(['newest','oldest','status','price_asc','price_desc','date_asc','date_desc']); $filterPerPageDefault=50; return view('owner.pro-orders.index',compact('companies','orders','filters','filterFields','sortOptions','filterPerPageDefault')); }
 private function ordersQuery(){return Order::with('company','lines')->whereHas('company',fn($q)=>$q->where('user_id',auth()->id()));}
 public function poll(Request $r){ $after=(int)$r->query('after',0); $orders=$this->ordersQuery()->where('id','>',$after)->where('status','Pending')->latest()->get();
  return response()->json(['pending'=>$this->ordersQuery()->where('status','Pending')->count(),'new'=>$orders->map(fn($o)=>['id'=>$o->id,'total'=>(string)$o->billing_total,'name'=>$o->billing_name])->values()]); }
 public function accept(Request $r,Order $order){ $this->own($order); $before=ChangeNotification::snapshot($order); $d=$r->validate(['prep_minutes'=>'required|integer|min:1|max:480']);
  if(!$order->applyStatus('Confirmed')) return back()->withErrors(['status'=>__('panel.cannot_change_order_status')]);
  $order->forceFill(['prep_minutes'=>$d['prep_minutes'],'accepted_at'=>now(),'estimated_ready_at'=>now()->addMinutes($d['prep_minutes'])])->save(); $this->mail($order);
  return back()->with(ChangeNotification::updated('order',$before,$order,['status','prep_minutes','estimated_ready_at'])); }
 public function status(Request $r,Order $order){ $this->own($order); $before=ChangeNotification::snapshot($order); $d=$r->validate(['status'=>'required|in:Rejected,Shipped,ReadyForPickup,Completed,Cancelled']);
  if(!$order->applyStatus($d['status'])) return back()->withErrors(['status'=>__('panel.cannot_change_order_status')]); $this->mail($order); return back()->with(ChangeNotification::updated('order',$before,$order,['status'])); }
 private function mail(Order $o){ if($o->billing_email) SafeMailer::queue(new OrderStatusChanged($o,$o->billing_email),['order_id'=>$o->id]); }
 public function print(Order $order){ $this->own($order); $order->load('company','lines'); return view('owner.pro-orders.print',compact('order')); }
 public function settings(Request $r,Company $company){ $this->authorizeOwnership($company->user_id); $before=ChangeNotification::snapshot($company);
  $d=$r->validate(['orders_open'=>'nullable|boolean','minimum_order'=>'required|numeric|min:0|max:10000','delivery_minutes'=>'required|integer|min:1|max:1440']);
  $company->forceFill(['orders_open'=>$r->boolean('orders_open'),'minimum_order'=>$d['minimum_order'],'delivery_minutes'=>$d['delivery_minutes']])->save();
  return back()->with(ChangeNotification::updated('shop_settings',$before,$company,['orders_open','minimum_order','delivery_minutes'])); }
 public function soldOut(Product $product){ $this->authorizeOwnership($product->company?->user_id); $before=ChangeNotification::snapshot($product); $product->forceFill(['sold_out'=>!$product->sold_out])->save(); return back()->with(ChangeNotification::updated('product',$before,$product,['sold_out'])); }
 public function report(Request $r): StreamedResponse { $q=$this->ordersQuery();
  if($r->filled('from'))$q->whereDate('created_at','>=',$r->query('from')); if($r->filled('to'))$q->whereDate('created_at','<=',$r->query('to'));
  $orders=$q->latest()->get();
  return response()->streamDownload(function()use($orders){$h=fopen('php://output','w');fputcsv($h,['id','date','company','customer','phone','status','delivery','subtotal','vat','shipping','total','payment','prep_minutes']);
   foreach($orders as $o)fputcsv($h,[$o->id,$o->created_at,$o->company?->title,$o->billing_name,$o->billing_phone,$o->status,$o->delivery_method,$o->billing_subtotal,$o->billing_tax,$o->shipping_cost,$o->billing_total,$o->payment_method,$o->prep_minutes]);fclose($h);},'orders-report.csv',['Content-Type'=>'text/csv']); }
}
