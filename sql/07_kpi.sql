-- SADAYA | KPI baseline | MariaDB 10.4 | read-only
USE sadaya;
-- 1. Ringkasan historis (bukan saldo atau pendapatan terverifikasi)
SELECT COUNT(DISTINCT warga_key) AS warga_tercatat,
 COUNT(DISTINCT sesi_key) AS sesi_historis, COUNT(*) AS catatan_historis,
 COUNT(DISTINCT CASE WHEN nominal_rp>0 THEN warga_key END) AS warga_nominal_positif,
 COUNT(CASE WHEN nominal_rp>0 THEN 1 END) AS catatan_positif,
 SUM(nominal_rp) AS nominal_historis_rp,
 ROUND(AVG(CASE WHEN nominal_rp>0 THEN nominal_rp END),2) AS rata_rata_positif_rp
FROM fact_partisipasi WHERE status_setoran='historis' AND sumber_data='real';
-- 2. Tren per bulan yang tercatat (bulan hilang tidak diasumsikan nol)
SELECT d.tahun,d.bulan,COUNT(*) AS catatan_warga,
 COUNT(DISTINCT CASE WHEN p.nominal_rp>0 THEN p.warga_key END) AS warga_nominal_positif,
 SUM(p.nominal_rp) AS nominal_historis_rp
FROM fact_partisipasi p JOIN dim_sesi d ON d.sesi_key=p.sesi_key
WHERE p.status_setoran='historis' AND p.sumber_data='real'
GROUP BY d.tahun,d.bulan ORDER BY d.tahun,d.bulan;
-- 3. Perubahan dibanding sesi tercatat sebelumnya, bukan selalu bulan sebelumnya
WITH per_sesi AS (
 SELECT d.sesi_key,d.kode_sesi,d.tanggal,SUM(p.nominal_rp) AS nominal_rp
 FROM fact_partisipasi p JOIN dim_sesi d ON d.sesi_key=p.sesi_key
 WHERE p.status_setoran='historis' AND p.sumber_data='real'
 GROUP BY d.sesi_key,d.kode_sesi,d.tanggal
), pembanding AS (
 SELECT *,LAG(nominal_rp) OVER (ORDER BY tanggal,sesi_key) AS nominal_sebelumnya,
 LAG(tanggal) OVER (ORDER BY tanggal,sesi_key) AS tanggal_sebelumnya FROM per_sesi
)
SELECT kode_sesi,tanggal,nominal_rp,tanggal_sebelumnya,nominal_sebelumnya,
 ROUND(100.0*(nominal_rp-nominal_sebelumnya)/NULLIF(nominal_sebelumnya,0),2) AS perubahan_persen
FROM pembanding ORDER BY tanggal,sesi_key;
-- 4. Aktivitas historis per kode warga; identitas pribadi tidak digunakan
SELECT w.kode_warga,COUNT(DISTINCT p.sesi_key) AS sesi_tercatat,
 COUNT(DISTINCT CASE WHEN p.nominal_rp>0 THEN p.sesi_key END) AS sesi_nominal_positif,
 SUM(p.nominal_rp) AS nominal_historis_rp
FROM fact_partisipasi p JOIN dim_warga w ON w.warga_key=p.warga_key
WHERE p.status_setoran='historis' AND p.sumber_data='real'
GROUP BY w.warga_key,w.kode_warga ORDER BY sesi_nominal_positif DESC,w.kode_warga;
-- 5. Estimasi berat, khusus rincian simulasi dari baseline historis
SELECT COUNT(*) AS jumlah_detail_simulasi,SUM(berat_kg) AS estimasi_berat_kg,
 SUM(nilai_rp) AS nominal_alokasi_simulasi_rp
FROM fact_setoran WHERE sumber_detail='simulasi' AND status_setoran='historis' AND sumber_data='real';
-- 6. Komposisi estimasi, bukan hasil timbang aktual
WITH komposisi AS (
 SELECT j.jenis_sampah,COUNT(*) AS jumlah_detail,SUM(f.berat_kg) AS estimasi_berat_kg,
 SUM(f.nilai_rp) AS estimasi_nilai_rp
 FROM fact_setoran f JOIN dim_jenis j ON j.jenis_key=f.jenis_key
 WHERE f.sumber_detail='simulasi' AND f.status_setoran='historis' AND f.sumber_data='real'
 GROUP BY j.jenis_key,j.jenis_sampah
)
SELECT *,ROUND(100.0*estimasi_berat_kg/NULLIF(SUM(estimasi_berat_kg) OVER (),0),2) AS proporsi_berat_persen
FROM komposisi ORDER BY estimasi_berat_kg DESC;
-- 7. Berat aktual terverifikasi; akun demo tidak termasuk
SELECT COUNT(*) AS jumlah_detail_aktual,SUM(f.berat_kg) AS berat_aktual_kg
FROM fact_setoran f JOIN dim_warga w ON w.warga_key=f.warga_key
WHERE f.sumber_detail='real' AND f.sumber_data='real' AND f.status_setoran='disetujui'
 AND f.status_validasi='terverifikasi' AND w.is_demo=0 AND f.berat_kg IS NOT NULL;
-- 8. Ketersediaan data partisipasi: denominator anggota eligible belum tersedia
SELECT d.kode_sesi,d.tanggal,d.daftar_lengkap,COUNT(p.setoran_id) AS catatan_warga,
 COUNT(DISTINCT CASE WHEN p.nominal_rp>0 THEN p.warga_key END) AS warga_nominal_positif,
 CAST(NULL AS DECIMAL(8,2)) AS tingkat_partisipasi_persen,
 'Jumlah anggota yang memenuhi syarat belum tersedia' AS keterangan
FROM fact_partisipasi p JOIN dim_sesi d ON d.sesi_key=p.sesi_key
WHERE p.status_setoran='historis' AND p.sumber_data='real'
GROUP BY d.sesi_key,d.kode_sesi,d.tanggal,d.daftar_lengkap ORDER BY d.tanggal;
