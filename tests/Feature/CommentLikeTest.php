<?php
namespace Tests\Feature;
use App\Models\{Company, Like, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Hash, Http};
use Tests\TestCase;
// Εύρημα 17: φόρμες App\Company vs whitelist App\Models\*, όλα τα like
// έστελναν Event, διπλά likes, άκυρος κανόνας validation.
class CommentLikeTest extends TestCase {
    use RefreshDatabase;
    private $user; private $company;
    protected function setUp(): void {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);
        Http::fake();
        $this->user = User::create(['fullname' => 'Commenter', 'username' => 'commenter1',
            'email' => 'commenter@example.test', 'password' => Hash::make('password123')]);
        $this->company = new Company();
        $this->company->forceFill(['user_id' => $this->user->id, 'email' => 'shop@example.test',
            'active' => 1, 'delivery' => 'Yes']);
        foreach (['el', 'en'] as $locale) {
            $this->company->translateOrNew($locale)->title = 'shop-x';
            $this->company->translateOrNew($locale)->slug = 'shop-x';
            $this->company->translateOrNew($locale)->meta_description = 'x';
            $this->company->translateOrNew($locale)->meta_keywords = 'x';
            $this->company->translateOrNew($locale)->manager = 'x';
            $this->company->translateOrNew($locale)->description = 'x';
        }
        $this->company->save();
    }
    public function test_comment_on_company_with_legacy_and_short_type() {
        $this->actingAs($this->user)->post('/comment', [
            'comment' => 'First comment on the company',
            'commentable_id' => $this->company->id,
            'commentable_type' => 'App\\Company',
        ])->assertSessionHasNoErrors();
        $this->actingAs($this->user)->post('/comment', [
            'comment' => 'Second comment on the company',
            'commentable_id' => $this->company->id,
            'commentable_type' => 'Company',
        ])->assertSessionHasNoErrors();
        $this->assertSame(2, $this->company->comments()->count());
        $this->assertDatabaseHas('comments', [
            'commentable_id' => $this->company->id,
            'commentable_type' => 'App\\Models\\Company',
            'user_id' => $this->user->id,
        ]);
    }
    public function test_comment_rejects_non_whitelist_type_and_missing_target() {
        $this->actingAs($this->user)->post('/comment', [
            'comment' => 'Comment on a user is not allowed',
            'commentable_id' => $this->user->id,
            'commentable_type' => 'App\\Models\\User',
        ])->assertSessionHasErrors('commentable_type');
        $this->actingAs($this->user)->post('/comment', [
            'comment' => 'Comment on a missing company',
            'commentable_id' => 999999,
            'commentable_type' => 'App\\Models\\Company',
        ])->assertSessionHasErrors('commentable_id');
        $this->assertSame(0, $this->company->comments()->count());
    }
    public function test_like_correct_type_and_no_duplicate() {
        $payload = ['likeable_id' => $this->company->id, 'likeable_type' => 'App\\Company'];
        $this->actingAs($this->user)->post('/like', $payload)
            ->assertSessionHasNoErrors();
        // Διπλό πάτημα: δεν δημιουργείται δεύτερο like.
        $this->actingAs($this->user)->post('/like', $payload)
            ->assertSessionHasNoErrors();
        $this->assertSame(1, Like::count());
        $this->assertDatabaseHas('likes', [
            'user_id' => $this->user->id,
            'likeable_id' => $this->company->id,
            'likeable_type' => 'App\\Models\\Company',
        ]);
        $this->assertSame(1, $this->company->likes()->count());
    }
    public function test_like_rejects_non_whitelist_type() {
        $this->actingAs($this->user)->post('/like', [
            'likeable_id' => $this->user->id,
            'likeable_type' => 'App\\Models\\User',
            'user_id' => 999999, // αγνοείται: έρχεται από το session
        ])->assertSessionHasErrors('likeable_type');
        $this->assertSame(0, Like::count());
    }
}
