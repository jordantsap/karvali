<?php

namespace Tests\Feature;

use App\Http\Middleware\Language;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Η ρίζα / ανακατευθύνει στη γλώσσα (Language middleware -> /en)
     * και η αρχική σελίδα ανοίγει κανονικά.
     *
     * Σημείωση: το prefix γλώσσας μπαίνει στα routes από το
     * Request::segment(1) κατά το boot (RouteServiceProvider).
     * Στα tests το segment είναι κενό, οπότε τα routes δηλώνονται
     * χωρίς prefix και το /el δίνει 404 εδώ, ενώ στον πραγματικό
     * server κάθε αίτημα κάνει boot με segment el/en και δουλεύει.
     * Γι' αυτό η αρχική ελέγχεται στο / με κλειστό το Language
     * middleware, όπως κάνουν και τα υπόλοιπα tests.
     *
     * @return void
     */
    public function test_the_application_returns_a_successful_response()
    {
        $this->get('/')->assertRedirect('/en');

        $this->withoutMiddleware(Language::class);

        $this->get('/')->assertOk();
    }
}
