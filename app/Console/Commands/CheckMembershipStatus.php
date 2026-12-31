<?php

namespace App\Console\Commands;

use App\Models\Membership;
use Illuminate\Console\Command;

class CheckMembershipStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'member:inactive';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Change the status to inactive when end_date < now';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $expiredMemberships = Membership::where('end_date', '<', now())
            ->whereRaw('LOWER(status) = ?', ['active'])
            ->get();

        foreach ($expiredMemberships as $membership) {
            $membership->update(['status' => 'inactive']);
        }

        foreach(Membership::with('user')->whereRaw('LOWER(status)=?',['active'])->whereBetween('end_date',[now()->addDays(6)->toDateString(),now()->addDays(7)->toDateString()])->get() as $m){try{\Illuminate\Support\Facades\Mail::raw(__('panel.membership_expiring_soon'),fn($msg)=>$msg->to($m->user->email)->subject(__('panel.my_membership')));}catch(\Throwable $e){}}
        $this->info('Updated expired memberships.');
    }

}
