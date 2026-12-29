<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    /**
     * Μόνο ο ιδιοκτήτης (ή Admin/Super-Admin) αγγίζει την καταχώρηση.
     * $ownerId: το user_id του ιδιοκτήτη.
     */
    protected function authorizeOwnership($ownerId): void
    {
        $user = auth()->user();
        if (!$user->hasAnyRole(['Super-Admin', 'Admin']) && (int) $ownerId !== (int) $user->id) {
            abort(403);
        }
    }
}
