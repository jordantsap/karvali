<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

class Newsletter extends Model
{
    protected $fillable = ['name', 'email'];

    /**
     * Signed σύνδεσμος διαγραφής για emails/admin.
     * Δεν λήγει και δένεται με το APP_KEY: αν αλλάξει το κλειδί, παλιοί
     * σύνδεσμοι παύουν να ισχύουν.
     */
    public function unsubscribeUrl(): string
    {
        return URL::signedRoute('newsletters.unsubscribe', ['newsletter' => $this->id]);
    }
}
