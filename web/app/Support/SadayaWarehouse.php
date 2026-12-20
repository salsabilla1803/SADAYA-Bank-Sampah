<?php
namespace App\Support;
use Illuminate\Support\Facades\DB;
class SadayaWarehouse {
 public static function refresh(): void {
  $lock=DB::selectOne("SELECT GET_LOCK('sadaya_warehouse_refresh', 15) AS acquired");
  if ((int)$lock->acquired!==1) throw new \RuntimeException('Data Warehouse sedang diperbarui. Coba kembali.');
  try { DB::transaction(function(){
   DB::statement(<<<'SQL'
DELETE FROM fact_setoran
SQL
   );
   DB::statement(<<<'SQL'
DELETE FROM fact_partisipasi
SQL
   );
   DB::statement(<<<'SQL'
DELETE FROM dim_jenis
SQL
   );
   DB::statement(<<<'SQL'
DELETE FROM dim_sesi
SQL
   );
   DB::statement(<<<'SQL'
DELETE FROM dim_warga
SQL
   );
   DB::statement(<<<'SQL'
INSERT INTO dim_warga(warga_key,kode_warga,is_demo)
SELECT id,kode_warga,is_demo FROM users WHERE role='warga'
SQL
   );
   DB::statement(<<<'SQL'
INSERT INTO dim_sesi(sesi_key,kode_sesi,tanggal,bulan,tahun,daftar_lengkap,status_sesi)
SELECT id,kode_sesi,tanggal,MONTH(tanggal),YEAR(tanggal),daftar_lengkap,status_sesi FROM sesi_setor
SQL
   );
   DB::statement(<<<'SQL'
INSERT INTO dim_jenis(jenis_key,jenis_sampah)
SELECT id,nama FROM jenis_sampah
SQL
   );
   DB::statement(<<<'SQL'
INSERT INTO fact_partisipasi(setoran_id,warga_key,sesi_key,nominal_rp,indikator_nominal_positif,status_setoran,sumber_data,status_validasi)
SELECT s.id,s.user_id,s.sesi_id,s.total_rp,(s.total_rp>0),s.status_setoran,s.sumber_data,s.status_validasi
FROM setoran s JOIN dim_warga w ON w.warga_key=s.user_id
WHERE s.status_setoran='historis' OR (s.status_setoran='disetujui' AND s.status_validasi='terverifikasi')
SQL
   );
   DB::statement(<<<'SQL'
INSERT INTO fact_setoran(detail_id,setoran_id,warga_key,sesi_key,jenis_key,berat_kg,harga_saat_setor,nilai_rp,sumber_detail,sumber_data,status_setoran,status_validasi)
SELECT d.id,p.setoran_id,p.warga_key,p.sesi_key,d.jenis_id,d.berat_kg,d.harga_saat_setor,d.nilai_rp,d.sumber_detail,p.sumber_data,p.status_setoran,p.status_validasi
FROM setoran_detail d JOIN fact_partisipasi p ON p.setoran_id=d.setoran_id
SQL
   );
  }); } finally { DB::selectOne("SELECT RELEASE_LOCK('sadaya_warehouse_refresh') AS released"); }
 }
}
