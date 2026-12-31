<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // Ποτέ πραγματικό δίκτυο/email στα tests: το auto-translate
        // observer καλούσε MyMemory (timeout 8s/πεδίο) σε κάθε save
        // translatable μοντέλου. Τα tests που ελέγχουν μετάφραση
        // το ενεργοποιούν ρητά στο δικό τους setUp με Http::fake().
        Http::preventStrayRequests();
        Mail::fake();
    }

    // Ένα bcrypt hash για όλα τα test users, όχι Hash::make ανά χρήστη.
    protected static function passwordHash(): string
    {
        static $hash = null;

        return $hash ??= Hash::make('password123');
    }
}
