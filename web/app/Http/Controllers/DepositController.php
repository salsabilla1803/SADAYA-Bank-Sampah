<?php
namespace App\Http\Controllers;

use App\Support\SadayaSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DepositController extends Controller
{
    private function user(Request $r, bool $warga = false)
    {
        $u = DB::table('users')->where('id', $r->session()->get('sadaya_id'))->where('status_akun', 'aktif')->first();
        abort_unless($u && $r->session()->has('sadaya_stamp') && hash_equals(hash('sha256', (string)$u->password_hash.'|'.$u->session_version), (string)$r->session()->get('sadaya_stamp')), 403);
        abort_if($warga && $u->role !== 'warga', 403);
        abort_if($u->wajib_ganti_password, 403);
        return $u;
    }

    private function records($u)
    {
        $q = DB::table('setoran as s')->join('sesi_setor as t','t.id','=','s.sesi_id')->join('users as w','w.id','=','s.user_id');
        if ($u->role !== 'admin') $q->where('s.user_id',$u->id);
        return $q;
    }

    public function index(Request $r)
    {
        $u = $this->user($r);
        $filter = $r->query('status','pending');
        if (!in_array($filter,['semua','pending','disetujui','ditolak'],true)) $filter='pending';
        $q=$this->records($u)->where('s.status_setoran','!=','historis');
        if ($filter !== 'semua') $q->where('s.status_setoran',$filter);
        $rows=$q->select('s.*','t.tanggal','w.kode_warga','w.nama')->orderByDesc('s.id')->paginate(15)->withQueryString();
        return view('sadaya.deposits',compact('rows','filter')+['user'=>$u]);
    }

    public function form(Request $r)
    {
        $u=$this->user($r,true);
        $today=SadayaSchedule::today()->toDateString();
        $session=DB::table('sesi_setor')->where('tanggal',$today)->where('status_sesi','dibuka')->first();
        $existing=$session?DB::table('setoran')->where('user_id',$u->id)->where('sesi_id',$session->id)->first():null;
        $kinds=DB::table('jenis_sampah')->where('status_aktif',1)->orderBy('nama')->get()->map(function($j)use($today){
            $j->rate=DB::table('harga_sampah')->where('jenis_id',$j->id)->where('status_harga','terverifikasi')->where('berlaku_dari','<=',$today)->orderByDesc('berlaku_dari')->value('harga_per_kg');
            return $j;
        })->filter(fn($j)=>$j->rate!==null)->values();
        return view('sadaya.deposit-form',compact('session','existing','kinds')+['user'=>$u]);
    }

    public function store(Request $r)
    {
        $u=$this->user($r,true);
        $v=$r->validate([
            'sesi_id'=>'required|integer', 'demo'=>'nullable|boolean',
            'items'=>'required|array|min:1|max:5',
            'items.*.jenis_id'=>'required|integer|distinct',
            'items.*.berat'=>'required|numeric|min:0.01|max:1000|regex:/^\d{1,4}(\.\d{1,2})?$/',
            'items.*.foto'=>'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ],[],['items.*.jenis_id'=>'jenis sampah','items.*.berat'=>'berat pengajuan','items.*.foto'=>'foto sampah']);
        $paths=[];
        try {
            $id=DB::transaction(function()use($u,$v,$r,&$paths){
                // Serialize against schedule closing; never accept past or closed sessions.
                $s=DB::table('sesi_setor')->where('id',$v['sesi_id'])->lockForUpdate()->first();
                if(!$s || $s->status_sesi!=='dibuka' || $s->tanggal!==SadayaSchedule::today()->toDateString()) throw ValidationException::withMessages(['sesi_id'=>'Sesi tidak sedang dibuka hari ini.']);
                $fresh=DB::table('users')->where('id',$u->id)->lockForUpdate()->first();
                abort_unless($fresh && $fresh->status_akun==='aktif' && $fresh->role==='warga' && !$fresh->wajib_ganti_password && hash_equals(hash('sha256',(string)$fresh->password_hash.'|'.$fresh->session_version),(string)$r->session()->get('sadaya_stamp')),403);
                if(DB::table('setoran')->where('sesi_id',$s->id)->where('user_id',$u->id)->exists()) throw ValidationException::withMessages(['sesi_id'=>'Anda sudah memiliki pengajuan pada sesi ini.']);
                $source=($fresh->is_demo || !empty($v['demo']))?'demo':'real';
                $details=[];$total=0;
                $items=collect($v['items'])->sortBy('jenis_id');
                foreach($items as $item){
                    $j=DB::table('jenis_sampah')->where('id',$item['jenis_id'])->lockForUpdate()->first();
                    if(!$j || !$j->status_aktif) throw ValidationException::withMessages(['items'=>'Jenis sampah sudah tidak aktif.']);
                    $rate=DB::table('harga_sampah')->where('jenis_id',$j->id)->where('status_harga','terverifikasi')->where('berlaku_dari','<=',$s->tanggal)->orderByDesc('berlaku_dari')->lockForUpdate()->first();
                    if(!$rate) throw ValidationException::withMessages(['items'=>'Tarif resmi belum tersedia untuk '.$j->nama.'.']);
                    $parts=explode('.',(string)$item['berat']);
                    $cent=(int)$parts[0]*100+(int)str_pad($parts[1]??'',2,'0');
                    $nilai=intdiv($cent*(int)$rate->harga_per_kg+50,100);
                    $path=$item['foto']->store('sadaya/setoran','local');
                    if(!$path) throw new \RuntimeException('Foto gagal disimpan.');
                    $paths[]=$path;
                    $details[]=['jenis_id'=>$j->id,'berat_diajukan'=>$item['berat'],'berat_kg'=>null,'harga_saat_setor'=>$rate->harga_per_kg,'nilai_rp'=>$nilai,'foto_path'=>$path,'sumber_detail'=>$source];
                    $total+=$nilai;
                }
                $id=DB::table('setoran')->insertGetId(['user_id'=>$u->id,'sesi_id'=>$s->id,'total_rp'=>$total,'status_setoran'=>'pending','sumber_data'=>$source,'status_validasi'=>'belum_terverifikasi']);
                foreach($details as $detail) DB::table('setoran_detail')->insert($detail+['setoran_id'=>$id]);
                return $id;
            });
        } catch(\Throwable $e) {
            foreach($paths as $path) Storage::disk('local')->delete($path);
            throw $e;
        }
        return redirect()->route('deposits.show',$id)->with('notice','Pengajuan berhasil dikirim. Nominal masih estimasi, menunggu verifikasi Admin.');
    }

    public function show(Request $r,$id)
    {
        $u=$this->user($r);
        $row=$this->records($u)->where('s.id',$id)->select('s.*','t.tanggal','w.kode_warga','w.nama')->first();
        abort_unless($row,404);
        $details=DB::table('setoran_detail as d')->join('jenis_sampah as j','j.id','=','d.jenis_id')->where('d.setoran_id',$id)->select('d.*','j.nama')->orderBy('d.id')->get();
        $kinds=DB::table('jenis_sampah')->orderBy('nama')->get();
        return view('sadaya.deposit-detail',compact('row','details','kinds')+['user'=>$u]);
    }

    public function verify(Request $r,$id)
    {
        $u=$this->user($r); abort_unless($u->role==='admin',403);
        $v=$r->validate(['action'=>'required|in:approve,reject','reason'=>'required_if:action,reject|nullable|string|max:1000','items'=>'required_if:action,approve|array','items.*.jenis_id'=>'required_with:items|integer','items.*.berat'=>'required_with:items|numeric|min:0.01|max:1000|regex:/^\d{1,4}(\.\d{1,2})?$/']);
        DB::transaction(function()use($u,$v,$id,$r){
            $fresh=DB::table('users')->where('id',$u->id)->lockForUpdate()->first();
            abort_unless($fresh && $fresh->role==='admin' && $fresh->status_akun==='aktif' && !$fresh->wajib_ganti_password && hash_equals(hash('sha256',(string)$fresh->password_hash.'|'.$fresh->session_version),(string)$r->session()->get('sadaya_stamp')),403);
            $s=DB::table('setoran')->where('id',$id)->lockForUpdate()->first(); abort_unless($s,404);
            if($s->status_setoran!=='pending') throw ValidationException::withMessages(['action'=>'Setoran sudah diproses.']);
            $session=DB::table('sesi_setor')->where('id',$s->sesi_id)->first();
            if(!$session || $session->tanggal>SadayaSchedule::today()->toDateString() || !in_array($session->status_sesi,['dibuka','ditutup'],true)) throw ValidationException::withMessages(['action'=>'Sesi belum dapat diverifikasi.']);
            $audit=['diverifikasi_oleh'=>$u->id,'diverifikasi_at'=>now('Asia/Jakarta')->format('Y-m-d H:i:s')];
            if($v['action']==='reject'){ DB::table('setoran')->where('id',$id)->update($audit+['status_setoran'=>'ditolak','alasan_penolakan'=>$v['reason']]); return; }
            $details=DB::table('setoran_detail')->where('setoran_id',$id)->orderBy('id')->lockForUpdate()->get();
            if(!$details->count() || count($v['items'])!==$details->count()) throw ValidationException::withMessages(['items'=>'Rincian tidak lengkap.']);
            $total=0;
            foreach($details as $d){
                $item=$v['items'][$d->id]??null;
                if(!$item) throw ValidationException::withMessages(['items'=>'Rincian tidak sesuai.']);
                $kind=DB::table('jenis_sampah')->where('id',$item['jenis_id'])->first();
                if(!$kind) throw ValidationException::withMessages(['items'=>'Jenis tidak ditemukan.']);
                $rate=(int)$d->harga_saat_setor;
                if((int)$kind->id!==(int)$d->jenis_id){
                    $rate=DB::table('harga_sampah')->where('jenis_id',$kind->id)->where('status_harga','terverifikasi')->where('berlaku_dari','<=',$session->tanggal)->orderByDesc('berlaku_dari')->value('harga_per_kg');
                    if($rate===null) throw ValidationException::withMessages(['items'=>'Tarif resmi untuk jenis koreksi belum tersedia.']);
                }
                $parts=explode('.',(string)$item['berat']); $cent=(int)$parts[0]*100+(int)str_pad($parts[1]??'',2,'0');
                $nilai=intdiv($cent*(int)$rate+50,100); $total+=$nilai;
                DB::table('setoran_detail')->where('id',$d->id)->update(['jenis_id'=>$kind->id,'berat_kg'=>$item['berat'],'harga_saat_setor'=>$rate,'nilai_rp'=>$nilai]);
            }
            DB::table('setoran')->where('id',$id)->update($audit+['status_setoran'=>'disetujui','status_validasi'=>'terverifikasi','total_rp'=>$total]);
        });
        if($v['action']==='approve'){ try { \App\Support\SadayaWarehouse::refresh(); } catch(\Throwable $e){ report($e); return redirect()->route('deposits.show',$id)->with('notice','Setoran disetujui. Data Warehouse akan dicoba diperbarui kembali saat Analitik dibuka.'); }}
        return redirect()->route('deposits.show',$id)->with('notice',$v['action']==='approve'?'Setoran disetujui. Nominal final tersimpan.':'Setoran ditolak.');
    }

    public function photo(Request $r,$id)
    {
        $u=$this->user($r);
        $q=DB::table('setoran_detail as d')->join('setoran as s','s.id','=','d.setoran_id')->where('d.id',$id);
        if($u->role!=='admin') $q->where('s.user_id',$u->id);
        $path=$q->value('d.foto_path');
        abort_unless($path && str_starts_with($path,'sadaya/setoran/') && Storage::disk('local')->exists($path),404);
        return response()->file(Storage::disk('local')->path($path),['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
    }
}
