<?php

namespace App\Http\Livewire;

use Livewire\Component;
use App\Models\Role;
use App\Models\Plan;

class Dropdown extends Component
{
    public $roles;
    public $plans;
    public $selectedRole=null;

    public function mount()
    {
        // Με όνομα, όχι hardcoded id: τα id αλλάζουν ανά βάση/seed.
        $this->roles=Role::whereIn('name', \App\Http\Controllers\Auth\RegisterController::ALLOWED_REGISTRATION_ROLES)
                    ->get();
        $this->plans=Plan::all();
    }
    public function render()
    {
        return view('livewire.dropdown');
    }

    // public function updatedSelectedRole()
    // {
    //     dd('sdgfdhfghfghfghcfg');
    // }
}
