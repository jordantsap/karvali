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
     * Μόνο ο ίδιος ιδιοκτήτης αγγίζει την καταχώρησή του.
     * Super-Admin/Admin δεν έχουν εξαίρεση για owner items·
     * βλέπουν/διαγράφουν μόνο από Admin moderation routes.
     */
    protected function authorizeOwnership($ownerId): void
    {
        $user = auth()->user();
        if (!$user || (int) $ownerId !== (int) $user->id) {
            abort(403, __('panel.owner_item_forbidden'));
        }
    }

    protected function forbidAdminOwnerItem(): void
    {
        abort(403, __('panel.admin_owner_item_forbidden'));
    }
}
