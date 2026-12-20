<?php
namespace App\Support;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
class SadayaSchedule {
 public static function today(){return Carbon::today('Asia/Jakarta');}
 public static function reminders(){
  $today=self::today();
  return DB::table('sesi_setor')->whereIn('status_sesi',['terjadwal','dibuka'])->whereBetween('tanggal',[$today->toDateString(),$today->copy()->addDays(3)->toDateString()])->orderBy('tanggal')->get()->map(function($s)use($today){$s->hari=(int)$today->diffInDays(Carbon::parse($s->tanggal,'Asia/Jakarta'),false);return $s;})->filter(fn($s)=>in_array($s->hari,[0,1,3],true))->values();
 }
}
