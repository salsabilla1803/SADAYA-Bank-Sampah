<?php
namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Isolated SQLite schema; never uses the SADAYA production database. */
class SadayaMobileAuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:',
            'database.connections.sqlite.url'=>null,'session.driver'=>'array','cache.default'=>'array']);
        DB::purge('sqlite');
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('kode_warga')->unique(); $t->string('nama');
            $t->string('username')->unique(); $t->string('email')->nullable()->unique();
            $t->string('no_hp')->nullable(); $t->string('password_hash')->nullable();
            $t->string('role'); $t->string('status_akun'); $t->string('status_verifikasi');
            $t->unsignedInteger('session_version')->default(1); $t->boolean('wajib_ganti_password')->default(false);
            $t->boolean('is_demo')->default(false);
        });
        DB::table('users')->insert(['kode_warga'=>'TEST-1','nama'=>'Test Warga','username'=>'testwarga',
            'password_hash'=>Hash::make('testing-only-123'),'role'=>'warga','status_akun'=>'aktif','status_verifikasi'=>'terverifikasi']);
    }
    public function test_login_form_uses_same_origin_post(): void
    {
        $this->get('http://192.168.1.17:8000/login')->assertOk()->assertSee('action="/login"',false)->assertSee('name="_token"',false);
    }
    public function test_invalid_password_returns_error_and_no_password_flash(): void
    {
        $this->post('/login',['username'=>'testwarga','password'=>'wrong'])->assertRedirect(route('login'))->assertSessionHasErrors('username');
        $this->assertNull(session()->getOldInput('password'));
    }
    public function test_active_user_can_log_in(): void
    {
        $this->post('/login',['username'=>'testwarga','password'=>'testing-only-123'])->assertRedirect(route('dashboard'))->assertSessionHas('sadaya_id')->assertSessionHas('sadaya_stamp');
    }
    public function test_registration_keeps_activation_required(): void
    {
        $this->post('/register',['nama'=>'Warga Baru','username'=>'newtest','password'=>'testing-only-456','password_confirmation'=>'testing-only-456'])->assertRedirect(route('login'))->assertSessionHas('notice');
        $this->assertDatabaseHas('users',['username'=>'newtest','role'=>'warga','status_akun'=>'nonaktif','status_verifikasi'=>'menunggu']);
    }
    public function test_guest_cannot_access_protected_routes(): void
    {
        foreach (['/harga','/setoran','/tabungan','/analitik','/dashboard','/warga'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }
    public function test_resident_cannot_access_admin_members(): void
    {
        $u=DB::table('users')->where('username','testwarga')->first();
        $this->withSession(['sadaya_id'=>$u->id,'sadaya_stamp'=>hash('sha256',$u->password_hash.'|'.$u->session_version)])->get('/warga')->assertForbidden();
    }
}
