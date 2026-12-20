<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
class MemberController extends Controller {
 private function admin(Request $r){
  $u=DB::table('users')->where('id',$r->session()->get('sadaya_id'))->where('status_akun','aktif')->first();
  abort_unless($u && $u->role==='admin' && hash_equals(hash('sha256',(string)$u->password_hash.'|'.$u->session_version),(string)$r->session()->get('sadaya_stamp')),403);
  return $u;
 }
 private function target($id){return DB::table('users')->where('role','warga')->where('id',$id)->firstOrFail();}
 public function index(Request $r){
  $u=$this->admin($r);$base=DB::table('users')->where('role','warga');
  $counts=['Semua'=>(clone $base)->count(),'Aktif'=>(clone $base)->where('status_akun','aktif')->count(),'Menunggu'=>(clone $base)->where('status_verifikasi','menunggu')->count(),'Nonaktif'=>(clone $base)->where('status_akun','nonaktif')->where('status_verifikasi','!=','menunggu')->count()];
  $q=clone $base;$search=trim((string)$r->query('q',''));$filter=$r->query('status','semua');
  if($search!=='')$q->where(function($x)use($search){foreach(['nama','username','kode_warga'] as $col)$x->orWhere($col,'like','%'.$search.'%');});
  if($filter==='aktif')$q->where('status_akun','aktif');if($filter==='menunggu')$q->where('status_verifikasi','menunggu');if($filter==='nonaktif')$q->where('status_akun','nonaktif')->where('status_verifikasi','!=','menunggu');
  $rows=$q->select('id','kode_warga','nama','username','email','no_hp','status_akun','status_verifikasi','is_demo')->orderBy('kode_warga')->paginate(15)->withQueryString();
  return view('sadaya.members',compact('rows','counts','search','filter')+['user'=>$u]);
 }
 public function form(Request $r, $id=null){$u=$this->admin($r);$member=$id===null?null:$this->target($id);return view('sadaya.member-form',compact('member')+['user'=>$u]);}
 public function save(Request $r,$id=null){
  $this->admin($r);$m=$id===null?null:$this->target($id);
  $rules=['nama'=>'required|string|max:100','username'=>['required','alpha_dash','max:50',Rule::unique('users')->ignore($m?->id)],'email'=>['nullable','email','max:150',Rule::unique('users')->ignore($m?->id)],'no_hp'=>'nullable|string|max:25|regex:/^[0-9+() -]+$/'];
  if(!$m)$rules['password']='required|string|min:10|max:72|confirmed';
  $v=$r->validate($rules);$data=collect($v)->only(['nama','username','email','no_hp'])->all();
  if(!$m){if(strlen($v['password'])>72)return back()->withErrors(['password'=>'Maksimal 72 byte.']); DB::table('users')->insert($data+['kode_warga'=>'W-'.Str::upper(Str::random(16)),'role'=>'warga','status_akun'=>'aktif','status_verifikasi'=>'disetujui','password_hash'=>Hash::make($v['password']),'wajib_ganti_password'=>true,'is_demo'=>false]);}
  else DB::table('users')->where('id',$m->id)->where('role','warga')->update($data);
  return redirect()->route('members')->with('notice','Data warga berhasil disimpan.');
 }
 public function status(Request $r,$id){
  $this->admin($r);$v=$r->validate(['action'=>'required|in:approve,reject,disable,enable']);
  return DB::transaction(function()use($id,$v){$m=DB::table('users')->where('role','warga')->where('id',$id)->lockForUpdate()->firstOrFail();$a=$v['action'];$data=[];
   if($a==='approve' && $m->status_verifikasi==='menunggu' && $m->password_hash)$data=['status_akun'=>'aktif','status_verifikasi'=>'disetujui'];
   if($a==='reject' && $m->status_verifikasi==='menunggu')$data=['status_akun'=>'nonaktif','status_verifikasi'=>'ditolak'];
   if($a==='disable' && $m->status_akun==='aktif')$data=['status_akun'=>'nonaktif'];
   if($a==='enable' && $m->status_akun==='nonaktif' && $m->status_verifikasi!=='menunggu' && $m->password_hash && $m->username)$data=['status_akun'=>'aktif','status_verifikasi'=>'disetujui'];
   if(!$data)return back()->withErrors(['status'=>'Tindakan tidak valid. Pastikan username dan password sudah tersedia.']);
   DB::table('users')->where('id',$id)->update($data+['session_version'=>DB::raw('session_version + 1')]);return back()->with('notice','Status akun berhasil diperbarui.');});
 }
 public function reset(Request $r,$id){$this->admin($r);$m=$this->target($id);$v=$r->validate(['password'=>'required|string|min:10|max:72|confirmed']);if(strlen($v['password'])>72)return back()->withErrors(['password'=>'Maksimal 72 byte.']);DB::table('users')->where('id',$id)->where('role','warga')->update(['password_hash'=>Hash::make($v['password']),'wajib_ganti_password'=>true,'session_version'=>DB::raw('session_version + 1')]);return back()->with('notice','Password sementara diperbarui. Status akun tidak berubah.');}
}
