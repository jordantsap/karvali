<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @deprecated Παλιό όνομα: οι εγγραφές newsletter ζουν πλέον μόνο στον
 * πίνακα newsletters (αυτόν που βλέπει το admin). Ο πίνακας subscribers
 * μένει ανέπαφος στη βάση, αλλά κανένας κώδικας δεν γράφει εκεί.
 */
class Subscriber extends Model
{
    protected $table = 'newsletters';
    protected $fillable = ['name', 'email'];
}
