$ErrorActionPreference = 'Stop'
$src = $PSScriptRoot
$dst = 'D:\Project\sadaya\web'
if (!(Test-Path (Join-Path $dst 'artisan')) -or !(Test-Path (Join-Path $dst '.env')) -or !(Test-Path (Join-Path $dst 'vendor\autoload.php'))) { throw 'Folder target tidak lengkap. Periksa path, .env, dan vendor. Tidak ada file yang diubah.' }
if (!(Test-Path (Join-Path $src 'public\css\mobile.css'))) { throw 'Ekstrak seluruh ZIP dahulu, jangan jalankan dari dalam ZIP.' }
if ($src.TrimEnd('\') -eq $dst.TrimEnd('\')) { throw 'Jalankan installer dari folder ekstrak TERPISAH, bukan folder proyek asli.' }
Write-Host "Target: $dst"; Write-Host 'Hentikan artisan serve (Ctrl+C) dahulu. Database, .env, vendor, storage tidak disalin.'
if ((Read-Host 'Ketik YA untuk backup dan pemasangan') -ne 'YA') { exit }
$backup = Join-Path (Split-Path $dst -Parent) ('web_backup_tahap28_' + (Get-Date -Format 'yyyyMMdd_HHmmss'))
New-Item -ItemType Directory -Path $backup | Out-Null
$dirs = @('app','bootstrap','config','public','resources','routes','tests','sql')
$files = @('artisan','composer.json','composer.lock','package.json','phpunit.xml','README.md','README_TAHAP28_MOBILE.txt')
function Copy-Tree($from,$to) {
    if (!(Test-Path $from)) { return }
    & robocopy $from $to /E /XJ /R:1 /W:1 /XD cache /NFL /NDL /NJH /NJS /NP | Out-Host
    if ($LASTEXITCODE -ge 8) { throw "Gagal menyalin $from (robocopy $LASTEXITCODE)" }
}
foreach ($d in $dirs) { Copy-Tree (Join-Path $dst $d) (Join-Path $backup $d) }
foreach ($f in $files) { if (Test-Path (Join-Path $dst $f)) { Copy-Item -LiteralPath (Join-Path $dst $f) -Destination $backup } }
Write-Host "Backup: $backup"
foreach ($d in $dirs) { Copy-Tree (Join-Path $src $d) (Join-Path $dst $d) }
foreach ($f in $files) { if (Test-Path (Join-Path $src $f)) { Copy-Item -LiteralPath (Join-Path $src $f) -Destination $dst -Force } }
Set-Location $dst
& php artisan optimize:clear
if ($LASTEXITCODE -ne 0) { throw 'File sudah disalin, tetapi pembersihan cache gagal. Periksa PHP dan konfigurasi Laravel.' }
Write-Host 'Pemasangan selesai. Jalankan php artisan serve --host=0.0.0.0 --port=8000'
Write-Host 'Pastikan log menunjukkan mobile.css?v=28 dan mobile.js?v=28.'
