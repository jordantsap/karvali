<?php

namespace App\Models;

use App\Notifications\QueuedResetPassword;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable // implements MustVerifyEmail
{
    use Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'fullname',
        'username',
        'membership',
        'email',
        'password',
        'token',
        'tel',
        'mobile',
        'newsletter',
        'active',
        'facebookid',
        'provider',
        'provider_id',
        'twitterid',
        'email_verified_at',
        'avatar',
    ];

    protected $casts = ['email_verified_at' => 'datetime', 'active' => 'boolean', 'blocked_at' => 'datetime'];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    /** Queue the reset email; the web request must not wait for SMTP. */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new QueuedResetPassword($token, app()->getLocale()));
    }

    /** Ρόλοι όπως φαίνονται στον χρήστη (Clubs αντί Group), χωρίς αλλαγή στη βάση. */
    public function displayRoleNames(): string
    {
        return $this->getRoleNames()
            ->map(fn ($name) => \App\Services\RoleDisplay::name($name))
            ->implode(', ');
    }

    public function identities()
    {
        return $this->hasMany('App\SocialIdentity');
    }

    public function companies()
    {
        return $this->hasMany('App\Models\Company');
    }

    public function posts()
    {
        return $this->hasMany('App\Models\Post');
    }

    public function accommodations()
    {
        return $this->hasMany(Accommodation::class);
    }
    public function groups()
    {
        return $this->hasMany(Group::class);
    }

    public function venues()
    {
        return $this->hasMany(Venue::class);
    }
    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function memberships(){return $this->hasMany(Membership::class);}
    public function membership(){return $this->hasOne(Membership::class)->latest('end_date');}

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function currentMembership()
    {
        return $this->hasOne(Membership::class)->whereRaw('LOWER(status) = ?', ['active'])->latest('end_date');
    }

    public function events()
    {
        return $this->hasMany('App\Models\Event');
    }

    public function products()
    {
        return $this->hasManyThrough(Product::class, Company::class);
    }

    public function rooms()
    {
        return $this->hasManyThrough(Room::class, Accommodation::class);
    }

    public function orders() { return $this->hasMany(Order::class); }
    public function comments()
    {
        return $this->hasMany('App\Models\Comment');
    }

    /**
     * The event map for the model.
     *
     * @var array
     */
    // protected $dispatchesEvents = [
    //     'created' => UserCreated::class,
    //     'updated' => UserUpdated::class,
    // ];
}
