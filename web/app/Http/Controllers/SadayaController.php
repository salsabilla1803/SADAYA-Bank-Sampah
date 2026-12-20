<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
class SadayaController extends Controller {
    private function user(Request $r) {
        if (!$r->session()->has('sadaya_id') || !$r->session()->has('sadaya_stamp')) return null;
        $u=DB::table('users')->where('id',$r->session()->get('sadaya_id'))->where('status_akun','aktif')->first();
        if(!$u || !$r->session()->has('sadaya_stamp') || !hash_equals(hash('sha256',(string)$u->password_hash.'|'.$u->session_version),(string)$r->session()->get('sadaya_stamp'))) return null;
        return $u;
    }
    public function home(Request $r) { return view('sadaya.home',['user'=>$this->user($r)]); }
    public function loginForm(Request $r) { return $this->user($r) ? redirect()->route('dashboard') : view('sadaya.auth',['mode'=>'login']); }
    public function registerForm(Request $r) { return $this->user($r) ? redirect()->route('dashboard') : view('sadaya.auth',['mode'=>'register']); }
    public function login(Request $r) {
        $v=$r->validate(['username'=>'required|string|max:50','password'=>'required|string|max:255'], ['username.required'=>'Username wajib diisi.','password.required'=>'Password wajib diisi.']);
        $u=DB::table('users')->where('username',$v['username'])->first();
        if (!$u || $u->status_akun!=='aktif' || !$u->password_hash || !Hash::check($v['password'],$u->password_hash)) return redirect()->route('login')->withErrors(['username'=>'Login gagal. Periksa username, password, atau status akun.'])->withInput($r->only('username'));
        $r->session()->regenerate(); $r->session()->put('sadaya_id',$u->id); $r->session()->put('sadaya_stamp',hash('sha256',(string)$u->password_hash.'|'.$u->session_version));
        return redirect()->route('dashboard');
    }
    public function register(Request $r) {
        $v=$r->validate(['nama'=>'required|string|max:100','username'=>'required|alpha_dash|max:50|unique:users,username','email'=>'nullable|email|max:150|unique:users,email','no_hp'=>'nullable|string|max:25|regex:/^[0-9+() -]+$/','password'=>'required|string|min:10|max:72|confirmed'], ['nama.required'=>'Nama wajib diisi.','username.required'=>'Username wajib diisi.','username.alpha_dash'=>'Username hanya boleh berisi huruf, angka, garis bawah atau tanda hubung.','username.unique'=>'Username sudah digunakan.','email.email'=>'Format email tidak valid.','email.unique'=>'Email sudah digunakan.','no_hp.regex'=>'Format nomor HP tidak valid.','password.required'=>'Password wajib diisi.','password.min'=>'Password minimal 10 karakter.','password.max'=>'Password maksimal 72 karakter.','password.confirmed'=>'Konfirmasi password tidak sama.']);
        if(strlen($v['password'])>72) return redirect()->route('register')->withErrors(['password'=>'Maksimal 72 byte.'])->withInput($r->only('nama','username','email','no_hp'));
        DB::table('users')->insert(['kode_warga'=>'W-'.Str::upper(Str::random(16)),'nama'=>$v['nama'],'username'=>$v['username'],'email'=>$v['email']??null,'no_hp'=>$v['no_hp']??null,'status_verifikasi'=>'menunggu','password_hash'=>Hash::make($v['password']),'role'=>'warga','status_akun'=>'nonaktif','is_demo'=>false]);
        return redirect()->route('login')->with('notice','Pendaftaran berhasil. Hubungi admin untuk aktivasi akun.');
    }
    public function logout(Request $r) { $r->session()->invalidate(); $r->session()->regenerateToken(); return redirect()->route('home'); }
    private function records($u) {
        $q=DB::table('setoran as s')->join('sesi_setor as t','t.id','=','s.sesi_id')->join('users as w','w.id','=','s.user_id');
        if($u->role!=='admin') $q->where('s.user_id',$u->id);
        return $q;
    }
    public function dashboard(Request $r) {
        $u=$this->user($r); if(!$u) return redirect()->route('login');
        if($u->role==='admin') \App\Support\SadayaWarehouse::refresh();
        $h=$this->records($u)->where('s.status_setoran','historis')->where('s.sumber_data','real');
        $stats=['Catatan historis'=>(clone $h)->count(),'Sesi tercatat'=>(clone $h)->distinct()->count('s.sesi_id'),'Nominal historis'=>'Rp'.number_format((clone $h)->sum('s.total_rp'),0,',','.')];
        $pending=null;
        if($u->role==='admin') {
            $stats['Warga tercatat']=(clone $h)->distinct()->count('s.user_id');
            $pending=['Pendaftaran warga'=>DB::table('users')->where('role','warga')->where('status_verifikasi','menunggu')->count(),'Setoran menunggu verifikasi'=>DB::table('setoran')->where('status_setoran','pending')->count(),'Pencairan menunggu verifikasi'=>DB::table('pencairan')->where('status_pencairan','pending')->count()];
        }
        $jadwal=DB::table('sesi_setor')->whereDate('tanggal','>=',\App\Support\SadayaSchedule::today()->toDateString())->whereIn('status_sesi',['terjadwal','dibuka'])->orderBy('tanggal')->first();
        $recent=$this->records($u)->select('s.id','t.tanggal','w.kode_warga','s.total_rp','s.status_setoran','s.sumber_data','s.status_validasi')->orderByDesc('t.tanggal')->orderByDesc('s.id')->limit(5)->get();
        $trend=collect(); $composition=collect(); $insights=[];
        if($u->role==='admin') {
            $trend=DB::table('fact_partisipasi as p')->join('dim_sesi as d','d.sesi_key','=','p.sesi_key')->where('p.status_setoran','historis')->where('p.sumber_data','real')->selectRaw('d.tanggal, SUM(p.nominal_rp) as nominal, COUNT(*) as jumlah')->groupBy('d.tanggal')->orderBy('d.tanggal')->get();
            $composition=DB::table('fact_setoran as f')->join('dim_jenis as j','j.jenis_key','=','f.jenis_key')->where('f.sumber_detail','simulasi')->where('f.status_setoran','historis')->where('f.sumber_data','real')->selectRaw('j.jenis_sampah, SUM(f.berat_kg) as berat')->groupBy('j.jenis_sampah')->orderByDesc('berat')->get();
            if($trend->count()>1) {
                $last=$trend->last(); $prev=$trend->get($trend->count()-2);
                $insights[]='Sesi tercatat terakhir memiliki '.$last->jumlah.' catatan, dibanding '.$prev->jumlah.' pada sesi sebelumnya. Periksa kelengkapan pencatatan sebelum menyimpulkan perubahan partisipasi.';
            }
            $insights[]='Rincian berat simulasi tidak menggantikan hasil penimbangan aktual.';
        }
        $impact=[];
        foreach(['real','demo'] as $origin){
            $q=DB::table('setoran as s')->join('users as w','w.id','=','s.user_id')->where('s.status_setoran','disetujui')->where('s.status_validasi','terverifikasi')->where('s.sumber_data',$origin);
            if($origin==='real') $q->where('w.is_demo',0);
            if($u->role==='warga') $q->where('s.user_id',$u->id);
            $kg=(clone $q)->join('setoran_detail as d','d.setoran_id','=','s.id')->where('d.sumber_detail',$origin)->sum('d.berat_kg');
            $credit=(clone $q)->sum('s.total_rp');
            $paid=DB::table('pencairan')->where('user_id',$u->id)->where('sumber_data',$origin)->where('status_pencairan','dibayar')->where('status_validasi','terverifikasi')->sum('nominal');
            $streak=0;
            if($u->role==='warga') {
                $attended=(clone $q)->pluck('s.sesi_id')->all();
                // Only closed, explicitly complete sessions with records of the selected source; historical excluded.
                $sessions=DB::table('sesi_setor as t')->where('t.status_sesi','ditutup')->where('t.daftar_lengkap',1)->whereExists(function($x)use($origin){$x->selectRaw('1')->from('setoran as z')->whereColumn('z.sesi_id','t.id')->where('z.sumber_data',$origin)->where('z.status_setoran','disetujui')->where('z.status_validasi','terverifikasi');})->orderByDesc('t.tanggal')->pluck('t.id');
                foreach($sessions as $id){if(!in_array($id,$attended))break;$streak++;}
            }
            $impact[$origin]=['kg'=>$kg,'credit'=>$credit,'balance'=>$credit-$paid,'streak'=>$streak,'sessions'=>$sessions??collect()];
        }
        return view('sadaya.dashboard',['impact'=>$impact,'user'=>$u,'stats'=>$stats,'pending'=>$pending,'jadwal'=>$jadwal,'recent'=>$recent,'trend'=>$trend,'composition'=>$composition,'insights'=>$insights]);
    }
    public function schedule(Request $r) {
        $u=$this->user($r); if(!$u) return redirect()->route('login');
        $rows=DB::table('sesi_setor')->select('sesi_setor.*')->selectSub(DB::table('setoran')->selectRaw('COUNT(*)')->whereColumn('sesi_id','sesi_setor.id'),'jumlah_setoran')->orderByDesc('tanggal')->paginate(15);
        return view('sadaya.schedule',['user'=>$u,'rows'=>$rows]);
    }
    public function history(Request $r) {
        $u=$this->user($r); if(!$u) return redirect()->route('login');
        $rows=$this->records($u)->select('s.id','t.tanggal','w.kode_warga','s.total_rp','s.status_setoran','s.sumber_data','s.status_validasi')->orderByDesc('t.tanggal')->orderBy('s.id')->paginate(15);
        return view('sadaya.history',['user'=>$u,'rows'=>$rows]);
    }
    private function admin(Request $r) {
        $u=$this->user($r); if($u && $u->role!=='admin') abort(403); return $u;
    }
    public function profile(Request $r) {
        $u=$this->user($r); if(!$u) return redirect()->route('login');
        return view('sadaya.profile',['user'=>$u]);
    }
    public function password(Request $r) {
        $u=$this->user($r); if(!$u) return redirect()->route('login');
        $v=$r->validate(['current_password'=>'required|string|max:255','password'=>'required|string|min:10|max:72|confirmed']);
        if(!Hash::check($v['current_password'],$u->password_hash)) return back()->withErrors(['current_password'=>'Password lama tidak sesuai.']);
        if(strlen($v['password'])>72) return back()->withErrors(['password'=>'Maksimal 72 byte.']);
        DB::table('users')->where('id',$u->id)->update(['password_hash'=>Hash::make($v['password']),'wajib_ganti_password'=>false]);
        $r->session()->regenerate(); $fresh=DB::table('users')->where('id',$u->id)->first(); $r->session()->put('sadaya_stamp',hash('sha256',$fresh->password_hash.'|'.$fresh->session_version)); return redirect()->route('dashboard')->with('notice','Password berhasil diperbarui.');
    }
    private function analysisData($source='historis',$from=null,$to=null) {
        $status=$source==='historis'?'historis':'disetujui';
        $origin=$source==='demo'?'demo':'real';
        $detail=$source==='historis'?'simulasi':$origin;
        $h=DB::table('fact_partisipasi as p')->join('dim_sesi as d','d.sesi_key','=','p.sesi_key')->join('dim_warga as w','w.warga_key','=','p.warga_key')->where('p.status_setoran',$status)->where('p.sumber_data',$origin)->when($source!=='historis',fn($q)=>$q->where('p.status_validasi','terverifikasi')->when($source==='aktual',fn($q)=>$q->where('w.is_demo',0)),fn($q)=>$q)->when($from,fn($q)=>$q->where('d.tanggal','>=',$from))->when($to,fn($q)=>$q->where('d.tanggal','<=',$to))->select('p.setoran_id','p.nominal_rp','d.tanggal','w.kode_warga')->get();
        $trend=$h->groupBy('tanggal')->sortKeys()->map(fn($g,$date)=>['label'=>$date,'nominal'=>(float)$g->sum('nominal_rp'),'jumlah'=>$g->count(),'positif'=>$g->where('nominal_rp','>',0)->count()])->values();
        $monthly=[]; foreach($trend as $t){$m=substr($t['label'],0,7);$monthly[$m]=($monthly[$m]??0)+$t['nominal'];}
        $months=[]; if(count($monthly)){ $start=\Carbon\Carbon::parse(array_key_first($monthly).'-01'); $end=\Carbon\Carbon::parse(array_key_last($monthly).'-01'); for($d=$start->copy();$d->lte($end);$d->addMonth()){ $m=$d->format('Y-m');$months[]=['label'=>$m,'value'=>$monthly[$m]??null]; }}
        $change=[]; $prev=null; foreach($trend as $t){$change[]=['label'=>$t['label'],'value'=>$prev!==null&&$prev!=0?100*($t['nominal']-$prev)/$prev:null];$prev=$t['nominal'];}
        $members=$h->groupBy('kode_warga')->map(fn($g,$code)=>['label'=>$code,'value'=>$g->where('nominal_rp','>',0)->count()])->sortByDesc('value')->values();
        $comp=DB::table('fact_setoran as f')->join('dim_jenis as j','j.jenis_key','=','f.jenis_key')->join('dim_sesi as d','d.sesi_key','=','f.sesi_key')->join('dim_warga as w','w.warga_key','=','f.warga_key')->where('f.sumber_detail',$detail)->where('f.status_setoran',$status)->where('f.sumber_data',$origin)->when($source!=='historis',fn($q)=>$q->where('f.status_validasi','terverifikasi')->when($source==='aktual',fn($q)=>$q->where('w.is_demo',0)))->when($from,fn($q)=>$q->where('d.tanggal','>=',$from))->when($to,fn($q)=>$q->where('d.tanggal','<=',$to))->selectRaw('j.jenis_sampah, SUM(f.berat_kg) as berat, SUM(f.nilai_rp) as nilai')->groupBy('j.jenis_sampah')->orderByDesc('berat')->get()->map(fn($x)=>['label'=>ucfirst($x->jenis_sampah),'value'=>(float)$x->berat,'nilai'=>(float)$x->nilai])->values();
        $positive=$h->where('nominal_rp','>',0)->pluck('nominal_rp')->map(fn($x)=>(float)$x)->sort()->values()->all();
        $quantile=function($q)use($positive){$i=(count($positive)-1)*$q;$lo=(int)floor($i);$hi=(int)ceil($i);return $positive[$lo]+($positive[$hi]-$positive[$lo])*($i-$lo);};
        $bounds=null;$out=collect();if(count($positive)){ $q1=$quantile(.25);$q3=$quantile(.75);$bounds=[$q1-1.5*($q3-$q1),$q3+1.5*($q3-$q1)];$out=$h->filter(fn($x)=>$x->nominal_rp>0&&($x->nominal_rp<$bounds[0]||$x->nominal_rp>$bounds[1]))->values(); }
        return compact('trend','months','change','members','comp','bounds','out');
    }
    public function analytics(Request $r) {
        $u=$this->admin($r);if(!$u)return redirect()->route('login');
        $v=$r->validate(['source'=>'nullable|in:historis,aktual,demo','from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d'.($r->filled('from')?'|after_or_equal:from':'')]);
        $source=$v['source']??'historis'; $from=$v['from']??null; $to=$v['to']??null;
        \App\Support\SadayaWarehouse::refresh();
        return view('sadaya.analytics',array_merge(compact('source','from','to')+['user'=>$u],$this->analysisData($source,$from,$to)));
    }
    
public function insight(Request $r)
{
    // Menggunakan autentikasi SADAYA existing.
    $u = $this->user($r);

    if (!$u) {
        return redirect()->route('login');
    }

    abort_unless(
        in_array($u->role, ['admin', 'warga'], true),
        403
    );

    abort_if($u->wajib_ganti_password, 403);

    // Validasi filter sumber data dan periode.
    $v = $r->validate([
        'source' => 'nullable|in:historis,aktual,demo',

        'from' => 'nullable|date_format:Y-m-d',

        'to' => 'nullable|date_format:Y-m-d'
            . ($r->filled('from')
                ? '|after_or_equal:from'
                : ''),
    ]);

    // Admin dapat melihat data historis secara default.
    // Warga menggunakan aktual atau demo sesuai akun.
    $defaultSource = $u->role === 'admin'
        ? 'historis'
        : ($u->is_demo ? 'demo' : 'aktual');

    $source = $v['source'] ?? $defaultSource;

    $from = $v['from'] ?? null;

    $to = $v['to'] ?? null;

    $warehouseWarning = null;

    // Memperbarui Data Warehouse menggunakan ETL existing.
    try {

        \App\Support\SadayaWarehouse::refresh();

    } catch (\Throwable $e) {

        report($e);

        $warehouseWarning =
            'Data Warehouse belum dapat diperbarui. '
            . 'Insight menggunakan data terakhir yang tersedia.';
    }

    if ($u->role === 'admin') {

        // Menggunakan analisis BI yang sudah tersedia.
        $analysis = $this->analysisData(
            $source,
            $from,
            $to
        );

        $insight = \App\Support\SadayaInsight::admin(
            $analysis,
            $source
        );

    } else {

        // Warga hanya dapat menganalisis data miliknya.
        $insight = \App\Support\SadayaInsight::warga(
            $u,
            $source,
            $from,
            $to
        );
    }

    return view('sadaya.insight', [

        'user' => $u,

        'source' => $source,

        'from' => $from,

        'to' => $to,

        'metrics' => $insight['metrics'],

        'cards' => $insight['cards'],

        'warehouseWarning' => $warehouseWarning,
    ]);
    }
    public function notifications(Request $r) {
        $u=$this->user($r);if(!$u)return redirect()->route('login');
        if($u->role!=='admin'){ $results=DB::table('setoran')->where('user_id',$u->id)->whereIn('status_setoran',['disetujui','ditolak'])->orderByDesc('diverifikasi_at')->limit(20)->get(); $payments=DB::table('pencairan')->where('user_id',$u->id)->whereIn('status_pencairan',['disetujui','ditolak','dibayar'])->orderByDesc('diproses_at')->limit(20)->get(); return view('sadaya.notifications',compact('results','payments')+['user'=>$u]); }
        $deposits=DB::table('setoran as s')->join('users as w','w.id','=','s.user_id')->where('s.status_setoran','pending')->select('s.id','w.kode_warga','s.created_at')->orderByDesc('s.created_at')->get();
        $withdrawals=DB::table('pencairan as p')->join('users as w','w.id','=','p.user_id')->where('p.status_pencairan','pending')->select('p.id','w.kode_warga','p.created_at')->orderByDesc('p.created_at')->get();
        $registrations=DB::table('users')->where('role','warga')->where('status_verifikasi','menunggu')->select('id','kode_warga','nama','created_at')->latest()->get();
        return view('sadaya.notifications',compact('deposits','withdrawals','registrations')+['user'=>$u]);
    }
}
