USE sadaya;
-- Initial baseline row counts (targets may change with future data).
SELECT 'dim_warga' AS tabel,22 AS target_awal,COUNT(*) AS aktual FROM dim_warga
UNION ALL SELECT 'dim_sesi',5,COUNT(*) FROM dim_sesi
UNION ALL SELECT 'dim_jenis',5,COUNT(*) FROM dim_jenis
UNION ALL SELECT 'fact_partisipasi',76,COUNT(*) FROM fact_partisipasi
UNION ALL SELECT 'fact_setoran',114,COUNT(*) FROM fact_setoran;
-- Historical nominal: do not interpret as confirmed income or balance.
SELECT a.nominal_oltp,b.nominal_dw,CAST(b.nominal_dw AS DECIMAL(20,0))-CAST(a.nominal_oltp AS DECIMAL(20,0)) AS selisih
FROM (SELECT COALESCE(SUM(total_rp),0) nominal_oltp FROM setoran WHERE status_setoran='historis' AND sumber_data='real') a
CROSS JOIN (SELECT COALESCE(SUM(nominal_rp),0) nominal_dw FROM fact_partisipasi WHERE status_setoran='historis' AND sumber_data='real') b;
-- Check detail provenance; estimated weights must not enter actual KPIs.
SELECT sumber_detail,COUNT(*) AS jumlah,SUM(nilai_rp) AS nominal_rincian,SUM(berat_kg) AS berat_kg FROM fact_setoran GROUP BY sumber_detail;
-- Historical monthly baseline, not participation rate.
SELECT ss.kode_sesi,ss.tanggal,COUNT(p.setoran_id) AS catatan_warga,
 SUM(p.indikator_nominal_positif) AS warga_nominal_positif,SUM(p.nominal_rp) AS nominal_historis,
 ss.daftar_lengkap
FROM fact_partisipasi p JOIN dim_sesi ss ON ss.sesi_key=p.sesi_key
WHERE p.status_setoran='historis' AND p.sumber_data='real'
GROUP BY ss.sesi_key,ss.kode_sesi,ss.tanggal,ss.daftar_lengkap ORDER BY ss.tanggal;
-- Actual verified non-demo weight; NULL means no observations.
SELECT COUNT(*) AS jumlah_detail_aktual,SUM(f.berat_kg) AS berat_aktual_kg
FROM fact_setoran f JOIN dim_warga w ON w.warga_key=f.warga_key
WHERE f.sumber_detail='real' AND f.sumber_data='real' AND f.status_setoran='disetujui' AND f.status_validasi='terverifikasi' AND w.is_demo=0 AND f.berat_kg IS NOT NULL;
