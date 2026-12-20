<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
class SadayaActivate extends Command {
    protected $signature='sadaya:activate {username}';
    protected $description='Aktifkan akun SADAYA lokal atau atur ulang password';
    public function handle(): int {
        $u=DB::table('users')->where('username',$this->argument('username'))->first();
        if(!$u){$this->error('Username tidak ditemukan.');return 1;}
        $this->info($u->kode_warga.' / '.$u->role);
        if(!$this->confirm('Aktifkan akun ini dan ganti password?')) return 1;
        $p=$this->secret('Password baru (10-72 byte)');
        if(!is_string($p)||strlen($p)<10||strlen($p)>72||$p!==$this->secret('Ulangi password')){$this->error('Password tidak valid atau berbeda.');return 1;}
        DB::table('users')->where('id',$u->id)->update(['password_hash'=>Hash::make($p),'status_akun'=>'aktif','status_verifikasi'=>'disetujui','wajib_ganti_password'=>false,'session_version'=>DB::raw('session_version + 1')]);
        $this->info('Akun berhasil diaktifkan.');return 0;
    }
}
