<?php
namespace Tests\Feature;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;
class ProfileTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->withoutMiddleware(\App\Http\Middleware\Language::class);
        foreach (['Super-Admin','Admin','Company/Products Owner','Accommodation/Rooms Owner','Venue/Events Owner','Group/Events Owner','Blogger','Customer'] as $r) Role::create(['name'=>$r]);
        app(PermissionRegistrar::class)->forgetCachedPermissions(); }
    private function user($name='alice',$role='Customer'){ $u=User::create(['fullname'=>$name,'username'=>$name,'email'=>$name.'@example.test','password'=>Hash::make('password123')]);
        $u->forceFill(['email_verified_at'=>now(),'active'=>1])->save(); $u->assignRole($role); return $u; }
    public function test_guest_cannot_open_profile(){ $this->get('/manage/profile')->assertRedirect(); }
    public function test_user_edits_own_profile_and_avatar(){
        $u=$this->user();
        $this->actingAs($u)->get('/manage/profile')->assertOk()->assertSee('alice');
        $this->actingAs($u)->put('/manage/profile',['fullname'=>'Alice New','username'=>'alice2','tel'=>'2510','mobile'=>'6900',
            'avatar'=>UploadedFile::fake()->image('a.jpg',100,100)])->assertRedirect();
        $u->refresh(); $this->assertSame('Alice New',$u->fullname); $this->assertSame('alice2',$u->username);
        $this->assertNotEmpty($u->avatar); $this->assertFileExists(public_path('images/avatars/'.$u->avatar));
        @unlink(public_path('images/avatars/'.$u->avatar));
    }
    public function test_username_must_be_unique(){
        $this->user('bob'); $u=$this->user();
        $this->actingAs($u)->put('/manage/profile',['username'=>'bob'])->assertSessionHasErrors('username');
        $this->assertSame('alice',$u->fresh()->username);
    }
    public function test_password_change_needs_current(){
        $u=$this->user();
        $this->actingAs($u)->put('/manage/profile/password',['current_password'=>'wrong','password'=>'newpassword1','password_confirmation'=>'newpassword1'])->assertSessionHasErrors('current_password');
        $this->actingAs($u)->put('/manage/profile/password',['current_password'=>'password123','password'=>'newpassword1','password_confirmation'=>'newpassword1'])->assertRedirect();
        $this->assertTrue(Hash::check('newpassword1',$u->fresh()->password));
    }
    public function test_email_change_needs_current_and_unique(){
        $this->user('bob'); $u=$this->user();
        $this->actingAs($u)->put('/manage/profile/email',['current_password'=>'password123','email'=>'bob@example.test'])->assertSessionHasErrors('email');
        $this->actingAs($u)->put('/manage/profile/email',['current_password'=>'wrong','email'=>'new@example.test'])->assertSessionHasErrors('current_password');
        $this->actingAs($u)->put('/manage/profile/email',['current_password'=>'password123','email'=>'new@example.test'])->assertRedirect();
        $u->refresh(); $this->assertSame('new@example.test',$u->email); $this->assertNull($u->email_verified_at);
    }
    public function test_profile_is_always_own_regardless_of_input(){
        $other=$this->user('bob'); $u=$this->user();
        $this->actingAs($u)->put('/manage/profile',['id'=>$other->id,'user_id'=>$other->id,'username'=>'alice','fullname'=>'Mine'])->assertRedirect();
        $this->assertSame('bob',$other->fresh()->fullname); $this->assertSame('Mine',$u->fresh()->fullname);
    }
    public function test_every_role_opens_profile(){
        foreach (['Super-Admin','Admin','Company/Products Owner','Blogger','Customer'] as $i=>$role){
            $this->actingAs($this->user('u'.$i,$role))->get('/manage/profile')->assertOk();
        }
    }
}
