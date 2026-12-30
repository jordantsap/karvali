<?php

namespace App\Http\Controllers\Client;

/**
 * Παλιό όνομα της φόρμας footer (route subscribers.store).
 * Η λογική ζει πλέον στο NewsletterController και γράφει στον πίνακα
 * newsletters που βλέπει το admin — όχι πια στον subscribers.
 */
class SubscriberController extends NewsletterController
{
}
