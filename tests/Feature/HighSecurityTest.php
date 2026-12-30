<?php
namespace Tests\Feature;
use App\Models\{Accommodation, AccommodationType, Company, Group, GroupType, Membership, Plan, Role, Room, User, Venue};
use App\Services\{HtmlSanitizer, SafeUpload};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;
// Υψηλά ευρήματα FULL-AUDIT-2026-12-30: XSS, membership, IDOR δημιουργίας,
// mass assignment, uploads. (Social linking: SocialLoginTest.)
class HighSecurityTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);
        foreach (['Super-Admin','Admin','Customer','Accommodation/Rooms Owner',
                  'Company/Products Owner','Venue/Events Owner','Group/Events Owner'] as $r) Role::create(['name' => $r]);
        Plan::create(['price' => 0, 'duration' => 30]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
    private function makeUser(string $name, string $role, ?string $membershipEnd = '+30 days'): User {
        $u = User::create(['fullname' => $name, 'username' => $name,
            'email' => $name . '@example.test', 'password' => Hash::make('password123')]);
        $u->forceFill(['email_verified_at' => now()])->save();
        $u->assignRole($role);
        if ($membershipEnd) Membership::create(['user_id' => $u->id, 'plan_id' => Plan::first()->id,
            'start_date' => now()->subDays(60), 'end_date' => now()->modify($membershipEnd), 'status' => 'active']);
        return $u;
    }
    public function test_description_xss_is_sanitized_but_formatting_kept() {
        $clean = HtmlSanitizer::clean('<p><b>Γεια</b></p><script>alert(1)</script>'
            . '<a href="javascript:alert(1)" onclick="x()">link</a><img src=x onerror=alert(1)>');
        $this->assertStringContainsString('<b>Γεια</b>', $clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
    }
    public function test_expired_or_missing_membership_redirects_active_passes() {
        $expired = $this->makeUser('expired1', 'Accommodation/Rooms Owner', '-1 day');
        $this->actingAs($expired)->get('/owner/bookings')->assertRedirect()->assertSessionHas('membership_error');
        $none = $this->makeUser('nomember1', 'Accommodation/Rooms Owner', null);
        $this->actingAs($none)->get('/owner/bookings')->assertRedirect()->assertSessionHas('membership_error');
        $active = $this->makeUser('active1', 'Accommodation/Rooms Owner');
        $this->actingAs($active)->get('/owner/bookings')->assertOk();
    }
    public function test_owner_cannot_create_in_anothers_parent() {
        $a = $this->makeUser('parentA', 'Accommodation/Rooms Owner');
        $b = $this->makeUser('parentB', 'Company/Products Owner');
        $type = new AccommodationType(); $type->forceFill([])->save();
        $acc = new Accommodation(); $acc->forceFill(['user_id' => $a->id, 'accommodation_type_id' => $type->id, 'active' => 1])->save();
        $company = new Company(); $company->forceFill(['user_id' => $a->id, 'delivery' => 'no', 'active' => 1])->save();
        $venue = new Venue(); $venue->forceFill(['user_id' => $a->id, 'telephone' => '2500000000', 'active' => 1])->save();
        $gtype = new GroupType(); $gtype->forceFill([])->save();
        $group = new Group(); $group->forceFill(['user_id' => $a->id, 'group_type' => $gtype->id, 'active' => 1])->save();
        $this->actingAs($b)->post('/owner/rooms', ['accommodation_id' => $acc->id])->assertForbidden();
        $this->actingAs($b)->post('/owner/products', ['company_id' => $company->id])->assertForbidden();
        $this->actingAs($b)->post('/owner/events', ['venue_id' => $venue->id])->assertForbidden();
        $this->actingAs($b)->post('/owner/clubevents', ['group_id' => $group->id])->assertForbidden();
        $this->assertSame(0, Room::count());
    }
    public function test_owner_update_cannot_transfer_ownership() {
        $a = $this->makeUser('massA', 'Company/Products Owner');
        $b = $this->makeUser('massB', 'Company/Products Owner');
        $company = new Company(); $company->forceFill(['user_id' => $a->id, 'delivery' => 'no', 'active' => 1])->save();
        $this->actingAs($a)->put('/owner/companies/' . $company->id,
            ['user_id' => $b->id, 'delivery' => 'no', 'active' => 1]);
        $this->assertSame($a->id, $company->fresh()->user_id);
        foreach ([Company::class, Accommodation::class, Venue::class, Group::class,
                  \App\Models\Event::class, \App\Models\Post::class] as $model) {
            $this->assertNull((new $model)->fill(['user_id' => 999])->user_id, $model);
        }
    }
    public function test_non_image_upload_rejected_and_filename_from_server() {
        $owner = $this->makeUser('upload1', 'Company/Products Owner');
        $evil = UploadedFile::fake()->create('evil.php', 10, 'application/x-php');
        $this->actingAs($owner)->post('/owner/companies', ['header' => $evil])
            ->assertSessionHasErrors('header');
        $img = UploadedFile::fake()->image('evil.php');
        $this->assertStringEndsWith('.jpg', SafeUpload::filename($img));
    }
}
