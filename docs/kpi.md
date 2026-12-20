# KEY PERFORMANCE INDICATORS (KPI)
# SISTEM INFORMASI BANK SAMPAH SADAYA

## 1. Tujuan
Mengukur kinerja pengelolaan bank sampah SADAYA
berdasarkan aspek lingkungan, ekonomi, dan
partisipasi masyarakat.

## 2. Indikator Kinerja

### K1 - Total Berat Sampah per Sesi
Rumus: SUM(berat_kg)
Satuan: Kilogram

### K2 - Total Nilai Setoran per Sesi
Rumus: SUM(total_rp)
Satuan: Rupiah

### K3 - Jumlah Warga yang Menyetor
Rumus: Jumlah warga dengan total_rp > 0
Satuan: Orang

### K4 - Tingkat Partisipasi Warga
Rumus: (Jumlah warga yang menyetor /
Jumlah warga tercatat) x 100
Satuan: Persen

### K5 - Rata-rata Nilai Setoran per Warga
Rumus: Total nilai setoran /
Jumlah warga yang menyetor
Satuan: Rupiah per warga

### K6 - Komposisi Jenis Sampah
Rumus: (Berat per jenis sampah /
Total berat sampah) x 100
Satuan: Persen

## 3. Ketentuan Pengolahan Data
- Data real dan simulasi dipisahkan.
- Identitas warga menggunakan kode anonim.
- Data mentah tidak boleh diubah.
- Data anomali diberi tanda, bukan dihapus.
- Tingkat partisipasi hanya dihitung pada
  sesi dengan daftar warga lengkap.
- Berat sampah hasil simulasi harus diberi label.