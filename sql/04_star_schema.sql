-- SADAYA: analytical tables; compatible with MariaDB 10.4.
USE sadaya;
CREATE TABLE IF NOT EXISTS dim_warga (
 warga_key INT UNSIGNED PRIMARY KEY,
 kode_warga VARCHAR(20) NOT NULL UNIQUE,
 is_demo BOOLEAN NOT NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS dim_sesi (
 sesi_key INT UNSIGNED PRIMARY KEY,
 kode_sesi VARCHAR(20) NOT NULL UNIQUE,
 tanggal DATE NOT NULL,
 bulan TINYINT UNSIGNED NOT NULL,
 tahun SMALLINT UNSIGNED NOT NULL,
 daftar_lengkap BOOLEAN NOT NULL,
 status_sesi VARCHAR(20) NOT NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS dim_jenis (
 jenis_key INT UNSIGNED PRIMARY KEY,
 jenis_sampah VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS fact_partisipasi (
 setoran_id INT UNSIGNED PRIMARY KEY,
 warga_key INT UNSIGNED NOT NULL,
 sesi_key INT UNSIGNED NOT NULL,
 nominal_rp BIGINT UNSIGNED NOT NULL,
 indikator_nominal_positif BOOLEAN NOT NULL,
 status_setoran VARCHAR(25) NOT NULL,
 sumber_data VARCHAR(25) NOT NULL,
 status_validasi VARCHAR(30) NOT NULL,
 UNIQUE(warga_key,sesi_key),
 FOREIGN KEY(warga_key) REFERENCES dim_warga(warga_key),
 FOREIGN KEY(sesi_key) REFERENCES dim_sesi(sesi_key)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS fact_setoran (
 detail_id INT UNSIGNED PRIMARY KEY,
 setoran_id INT UNSIGNED NOT NULL,
 warga_key INT UNSIGNED NOT NULL,
 sesi_key INT UNSIGNED NOT NULL,
 jenis_key INT UNSIGNED NOT NULL,
 berat_kg DECIMAL(10,2) NULL,
 harga_saat_setor BIGINT UNSIGNED NULL,
 nilai_rp BIGINT UNSIGNED NULL,
 sumber_detail VARCHAR(25) NOT NULL,
 sumber_data VARCHAR(25) NOT NULL,
 status_setoran VARCHAR(25) NOT NULL,
 status_validasi VARCHAR(30) NOT NULL,
 FOREIGN KEY(warga_key) REFERENCES dim_warga(warga_key),
 FOREIGN KEY(sesi_key) REFERENCES dim_sesi(sesi_key),
 FOREIGN KEY(jenis_key) REFERENCES dim_jenis(jenis_key),
 INDEX(setoran_id)
) ENGINE=InnoDB;
SHOW TABLES;
