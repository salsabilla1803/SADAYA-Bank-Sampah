<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class SadayaInsight
{
    /*
    |--------------------------------------------------------------------------
    | SADAYA INTELLIGENT RECOMMENDATION ENGINE
    |--------------------------------------------------------------------------
    | Metode:
    | - Descriptive Analytics
    | - Trend Analysis
    | - Rule-Based Recommendation
    | - Personalized Recommendation
    |--------------------------------------------------------------------------
    */

    private static function number($value, $decimals = 0)
    {
        return number_format(
            (float) $value,
            $decimals,
            ',',
            '.'
        );
    }

    private static function money($value)
    {
        return 'Rp' . self::number($value);
    }

    private static function card(
        $title,
        $value,
        $description,
        $recommendation,
        $level = 'info'
    ) {
        return compact(
            'title',
            'value',
            'description',
            'recommendation',
            'level'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 1. SMART INSIGHT ADMIN
    |--------------------------------------------------------------------------
    */

    public static function admin(array $data, string $source): array
    {
        $cards = [];

        $trend = collect($data['trend'])->values();
        $composition = collect($data['comp'])->values();
        $outliers = collect($data['out']);
        $members = collect($data['members']);

        $historical = $source === 'historis';
        $demo = $source === 'demo';

        $label = $historical
            ? 'catatan historis'
            : 'setoran terverifikasi';

        $metrics = [
            [
                'label' => ucfirst($label),
                'value' => self::number($trend->sum('jumlah'))
            ],
            [
                'label' => 'Tanggal tercatat',
                'value' => self::number($trend->count())
            ],
            [
                'label' => 'Warga tercatat',
                'value' => self::number($members->count())
            ],
            [
                'label' => $historical
                    ? 'Nominal historis'
                    : 'Nilai setoran',
                'value' => self::money($trend->sum('nominal'))
            ]
        ];

        /*
        |--------------------------------------------------------------
        | RULE A01 - Kecukupan data
        |--------------------------------------------------------------
        */

        if ($trend->isEmpty()) {

            $cards[] = self::card(
                'Ketersediaan data',
                'Belum tersedia',
                'Belum ada data yang memenuhi kriteria sumber dan periode yang dipilih.',
                'Lengkapi pencatatan dan verifikasi setoran sebelum melakukan analisis.',
                'warning'
            );

            return compact('metrics', 'cards');
        }

        /*
        |--------------------------------------------------------------
        | RULE A02 - Tren aktivitas pengumpulan
        |--------------------------------------------------------------
        */

        if ($trend->count() >= 2) {

            $last = $trend->last();

            $previous = $trend->get(
                $trend->count() - 2
            );

            $currentCount = (int) $last['jumlah'];

            $previousCount = (int) $previous['jumlah'];

            $change = $previousCount > 0
                ? (($currentCount - $previousCount)
                    / $previousCount) * 100
                : null;

            $description =
                'Tanggal tercatat terakhir (' .
                $last['label'] . ') memiliki ' .
                $currentCount . ' ' . $label .
                ', dibandingkan ' .
                $previousCount . ' pada ' .
                $previous['label'] . '.';

            if ($change === null) {

                $recommendation =
                    'Nilai pembanding belum memadai. ' .
                    'Lengkapi data sebelum menyimpulkan tren.';

                $level = 'info';

            } elseif ($change <= -20) {

                $recommendation =
                    'Periksa kelengkapan pencatatan. Jika penurunan ' .
                    'terkonfirmasi, tingkatkan sosialisasi dan ' .
                    'pengingat jadwal kepada warga.';

                $level = 'warning';

            } elseif ($change < 0) {

                $recommendation =
                    'Pantau aktivitas pada periode berikutnya ' .
                    'dan evaluasi keterlibatan warga.';

                $level = 'info';

            } elseif ($change > 0) {

                $recommendation =
                    'Pertahankan kegiatan pengumpulan dan ' .
                    'evaluasi kebutuhan kapasitas pelayanan.';

                $level = 'positive';

            } else {

                $recommendation =
                    'Jumlah catatan relatif stabil. ' .
                    'Pertahankan kegiatan sosialisasi dan pencatatan.';

                $level = 'info';
            }

            $cards[] = self::card(
                'Tren aktivitas pengumpulan',
                $change === null
                    ? 'Belum dapat dihitung'
                    : self::number($change, 2) . '%',
                $description,
                $recommendation,
                $level
            );

        } else {

            $cards[] = self::card(
                'Tren aktivitas pengumpulan',
                'Data terbatas',
                'Hanya tersedia satu tanggal pengumpulan yang tercatat.',
                'Lakukan pencatatan pada periode berikutnya untuk mendapatkan data pembanding.',
                'info'
            );
        }

        /*
        |--------------------------------------------------------------
        | RULE A03 - Perubahan nominal setoran
        |--------------------------------------------------------------
        */

        if ($trend->count() >= 2) {

            $last = $trend->last();
            $previous = $trend->get($trend->count() - 2);

            $current = (float) $last['nominal'];
            $previousValue = (float) $previous['nominal'];

            $change = $previousValue > 0
                ? (($current - $previousValue)
                    / $previousValue) * 100
                : null;

            if ($change === null) {

                $recommendation =
                    'Nominal pembanding bernilai nol atau tidak memadai. ' .
                    'Gunakan perbandingan nilai absolut.';

                $level = 'info';

            } elseif ($change < 0) {

                $recommendation =
                    'Evaluasi perubahan jumlah setoran, ' .
                    'komposisi sampah dan tarif yang berlaku.';

                $level = 'warning';

            } elseif ($change > 0) {

                $recommendation =
                    'Identifikasi faktor yang berkaitan dengan ' .
                    'peningkatan nilai setoran dan pertahankan pencatatan.';

                $level = 'positive';

            } else {

                $recommendation =
                    'Pantau konsistensi nominal pada periode berikutnya.';

                $level = 'info';
            }

            $cards[] = self::card(
                'Tren nominal setoran',
                $change === null
                    ? 'Belum dapat dihitung'
                    : self::number($change, 2) . '%',
                'Nominal terakhir ' . self::money($current) .
                ', dibandingkan ' . self::money($previousValue) .
                ' pada tanggal tercatat sebelumnya.',
                $recommendation,
                $level
            );
        }

        /*
        |--------------------------------------------------------------
        | RULE A04 - Komposisi sampah dominan
        |--------------------------------------------------------------
        */

        $totalWeight = (float) $composition->sum('value');

        if ($composition->isNotEmpty() && $totalWeight > 0) {

            $dominant = $composition
                ->sortByDesc('value')
                ->first();

            $percentage =
                ((float) $dominant['value'] / $totalWeight) * 100;

            $cards[] = self::card(
                $historical
                    ? 'Komposisi berat simulasi'
                    : 'Jenis sampah dominan',

                $dominant['label'],

                $dominant['label'] . ' memiliki ' .
                self::number($dominant['value'], 2) .
                ' kg atau ' .
                self::number($percentage, 2) .
                '% dari total berat pada sumber data ini.',

                $historical
                    ? 'Berat berasal dari rincian simulasi. Jangan '
                        . 'gunakan sebagai dasar kapasitas penyimpanan '
                        . 'sebelum tersedia penimbangan aktual.'
                    : 'Evaluasi kebutuhan wadah pemilahan dan '
                        . 'kapasitas penyimpanan berdasarkan '
                        . 'komposisi sampah terverifikasi.',

                $historical ? 'info' : 'positive'
            );

        } else {

            $cards[] = self::card(
                'Komposisi sampah',
                'Belum tersedia',
                'Belum tersedia rincian berat yang dapat dianalisis.',
                'Lengkapi pencatatan jenis dan berat sampah.',
                'info'
            );
        }

        /*
        |--------------------------------------------------------------
        | RULE A05 - Kualitas data nominal menggunakan IQR
        |--------------------------------------------------------------
        */

        $outlierCount = $outliers->count();

        $cards[] = self::card(
            'Pemeriksaan kualitas nominal',
            self::number($outlierCount) . ' outlier',

            empty($data['bounds'])
                ? 'Belum tersedia nominal positif untuk analisis IQR.'
                : 'Deteksi dilakukan menggunakan batas Interquartile Range (IQR).',

            empty($data['bounds'])
                ? 'Lengkapi data nominal untuk mendukung pemeriksaan kualitas data.'
                : ($outlierCount > 0
                    ? 'Periksa catatan nominal terhadap sumber aslinya. '
                        . 'Outlier bukan otomatis kesalahan.'
                    : 'Tidak ditemukan outlier berdasarkan batas IQR. '
                        . 'Tetap lakukan pemeriksaan data secara berkala.'),

            $outlierCount > 0 ? 'warning' : 'info'
        );

        /*
        |--------------------------------------------------------------
        | RULE A06 - Kontribusi pengumpulan sampah
        |--------------------------------------------------------------
        */

        if (!$historical) {

            $cards[] = self::card(
                $demo
                    ? 'Simulasi kontribusi pengumpulan'
                    : 'Kontribusi pengumpulan - SDGs 12',

                self::number($totalWeight, 2) . ' kg',

                $demo
                    ? 'Berat berasal dari transaksi pengujian.'
                    : 'Total berat sampah berdasarkan setoran '
                        . 'yang telah disetujui dan terverifikasi.',

                $demo
                    ? 'Gunakan data ini hanya untuk pengujian sistem.'
                    : 'Pertahankan pemilahan dan pengumpulan sampah '
                        . 'serta dokumentasikan proses pengelolaan '
                        . 'selanjutnya untuk mendukung SDGs 12.',

                $demo ? 'info' : 'positive'
            );
        }

        return compact('metrics', 'cards');
    }

    /*
    |--------------------------------------------------------------------------
    | 2. PERSONAL INSIGHT WARGA
    |--------------------------------------------------------------------------
    */

    public static function warga(
        $user,
        string $source,
        $from = null,
        $to = null
    ): array {

        $cards = [];

        $historical = $source === 'historis';

        $origin = $source === 'demo'
            ? 'demo'
            : 'real';

        $status = $historical
            ? 'historis'
            : 'disetujui';

        /*
        | Data selalu dibatasi berdasarkan ID Warga
        | yang sedang login.
        */

        $base = DB::table('fact_partisipasi as p')
            ->join(
                'dim_sesi as t',
                't.sesi_key',
                '=',
                'p.sesi_key'
            )
            ->join(
                'dim_warga as w',
                'w.warga_key',
                '=',
                'p.warga_key'
            )
            ->where('p.warga_key', $user->id)
            ->where('p.sumber_data', $origin)
            ->where('p.status_setoran', $status);

        if (!$historical) {

            $base->where(
                'p.status_validasi',
                'terverifikasi'
            );

            if ($origin === 'real') {
                $base->where('w.is_demo', 0);
            }
        }

        $allRecords = clone $base;

        if ($from) {
            $base->where('t.tanggal', '>=', $from);
        }

        if ($to) {
            $base->where('t.tanggal', '<=', $to);
        }

        $recordCount = (clone $base)->count();

        $sessionCount = (clone $base)
            ->distinct()
            ->count('p.sesi_key');

        $nominal = (float) (clone $base)
            ->sum('p.nominal_rp');

        $lastDate = (clone $base)
            ->max('t.tanggal');

        $metrics = [
            [
                'label' => $historical
                    ? 'Catatan pribadi'
                    : 'Setoran terverifikasi',
                'value' => self::number($recordCount)
            ],
            [
                'label' => 'Sesi tercatat',
                'value' => self::number($sessionCount)
            ],
            [
                'label' => $historical
                    ? 'Nominal historis'
                    : 'Nilai setoran',
                'value' => self::money($nominal)
            ],
            [
                'label' => 'Setoran tercatat terakhir',
                'value' => $lastDate ?? 'Belum ada'
            ]
        ];

        /*
        |--------------------------------------------------------------
        | RULE W01 - Aktivitas setoran pribadi
        |--------------------------------------------------------------
        */

        if ($recordCount === 0) {

            $cards[] = self::card(
                'Aktivitas setoran',
                'Belum tersedia',

                'Belum ada catatan pribadi untuk sumber '
                . 'dan periode yang dipilih.',

                'Periksa jadwal pengumpulan berikutnya dan '
                . 'siapkan sampah yang telah dipilah.',

                'info'
            );

            return compact('metrics', 'cards');
        }

        $cards[] = self::card(
            'Aktivitas setoran pribadi',
            self::number($sessionCount) . ' sesi',

            'Setoran terakhir tercatat pada ' .
            $lastDate . '.',

            'Pertahankan kebiasaan memilah sampah dan '
            . 'ikuti jadwal pengumpulan berikutnya.',

            'positive'
        );

        /*
        |--------------------------------------------------------------
        | RULE W02 - Jenis sampah dominan
        |--------------------------------------------------------------
        */

        $depositIds = (clone $base)
            ->select('p.setoran_id');

        $detailSource = $historical
            ? 'simulasi'
            : $origin;

        $composition = DB::table('fact_setoran as f')
            ->join(
                'dim_jenis as j',
                'j.jenis_key',
                '=',
                'f.jenis_key'
            )
            ->where('f.warga_key', $user->id)
            ->where('f.sumber_detail', $detailSource)
            ->whereIn('f.setoran_id', $depositIds)
            ->selectRaw(
                'j.jenis_sampah, ' .
                'SUM(f.berat_kg) as berat, ' .
                'COUNT(*) as jumlah'
            )
            ->groupBy('j.jenis_sampah')
            ->orderByDesc('berat')
            ->get();

        $weight = (float) $composition->sum('berat');

        if ($composition->isNotEmpty() && $weight > 0) {

            $dominant = $composition->first();

            $cards[] = self::card(
                $historical
                    ? 'Jenis dominan pada data simulasi'
                    : 'Pola sampah pribadi',

                ucfirst($dominant->jenis_sampah),

                'Berat tercatat kategori ini sebesar ' .
                self::number($dominant->berat, 2) .
                ' kg.',

                $historical
                    ? 'Data berat historis merupakan simulasi, '
                        . 'bukan bukti berat sampah yang pernah disetor.'
                    : 'Pertahankan pemilahan jenis sampah ini '
                        . 'dan pisahkan dari sampah lain.',

                'info'
            );
        }

        /*
        |--------------------------------------------------------------
        | RULE W03 - Konsistensi atau streak
        |--------------------------------------------------------------
        */

        if (!$historical) {

            $attended = (clone $allRecords)
                ->pluck('p.sesi_key')
                ->map(fn($id) => (int) $id)
                ->all();

            $sessions = DB::table('dim_sesi as t')
                ->where('t.status_sesi', 'ditutup')
                ->where('t.daftar_lengkap', 1)
                ->whereExists(function ($query) use ($origin) {

                    $query->selectRaw('1')
                        ->from('fact_partisipasi as p')
                        ->join(
                            'dim_warga as w',
                            'w.warga_key',
                            '=',
                            'p.warga_key'
                        )
                        ->whereColumn(
                            'p.sesi_key',
                            't.sesi_key'
                        )
                        ->where(
                            'p.status_setoran',
                            'disetujui'
                        )
                        ->where(
                            'p.status_validasi',
                            'terverifikasi'
                        )
                        ->where('p.sumber_data', $origin)
                        ->when(
                            $origin === 'real',
                            fn($q) => $q->where('w.is_demo', 0)
                        );

                })
                ->orderByDesc('t.tanggal')
                ->orderByDesc('t.sesi_key')
                ->pluck('t.sesi_key');

            $streak = 0;

            foreach ($sessions as $sessionId) {

                if (!in_array(
                    (int) $sessionId,
                    $attended,
                    true
                )) {
                    break;
                }

                $streak++;
            }

            $cards[] = self::card(
                'Konsistensi setoran',

                $sessions->isEmpty()
                    ? 'Belum dapat dinilai'
                    : $streak . ' sesi berturut-turut',

                'Streak dihitung dari seluruh riwayat sesi '
                . 'yang sudah ditutup dan memiliki daftar lengkap, '
                . 'bukan hanya periode filter.',

                $sessions->isEmpty()
                    ? 'Tunggu hingga sesi pengumpulan selesai '
                        . 'dan pencatatannya dinyatakan lengkap.'
                    : ($streak >= 3
                        ? 'Konsistensi setoran baik. Pertahankan kebiasaan ini.'
                        : 'Ikuti sesi pengumpulan berikutnya '
                            . 'untuk membangun konsistensi.'),

                $streak >= 3 ? 'positive' : 'info'
            );
        }

        /*
        |--------------------------------------------------------------
        | RULE W04 - Informasi nilai setoran dan tabungan
        |--------------------------------------------------------------
        */

        if (!$historical) {

            $totalCredit = (float) (clone $allRecords)
                ->sum('p.nominal_rp');

            $paid = (float) DB::table('pencairan')
                ->where('user_id', $user->id)
                ->where('sumber_data', $origin)
                ->where('status_pencairan', 'dibayar')
                ->where('status_validasi', 'terverifikasi')
                ->sum('nominal');

            $balance = $totalCredit - $paid;

            $cards[] = self::card(
                'Informasi tabungan',
                self::money($balance),

                'Saldo informatif dihitung dari seluruh nilai '
                . 'setoran terverifikasi dikurangi pencairan dibayar '
                . 'pada sumber data yang sama, tanpa filter tanggal.',

                'Pantau saldo dan status pencairan melalui '
                . 'halaman Tabungan.',

                'info'
            );
        }

        /*
        |--------------------------------------------------------------
        | RULE W05 - Kontribusi SDGs 12
        |--------------------------------------------------------------
        */

        if (!$historical) {

            $cards[] = self::card(
                $origin === 'demo'
                    ? 'Kontribusi pengujian'
                    : 'Kontribusi pengumpulan - SDGs 12',

                self::number($weight, 2) . ' kg',

                $origin === 'demo'
                    ? 'Berat sampah dari transaksi demo.'
                    : 'Total berat sampah pribadi yang telah '
                        . 'ditimbang dan diverifikasi pada periode terpilih.',

                $origin === 'demo'
                    ? 'Data demo tidak dihitung sebagai kontribusi '
                        . 'lingkungan aktual.'
                    : 'Lanjutkan pemilahan sampah dari rumah '
                        . 'dan ikuti kegiatan bank sampah secara rutin.',

                'positive'
            );

        } else {

            $cards[] = self::card(
                'Kontribusi lingkungan historis',
                'Belum terukur',

                'Catatan historis belum memiliki data berat aktual '
                . 'yang dapat digunakan untuk mengukur kontribusi.',

                'Gunakan setoran yang telah melalui penimbangan '
                . 'dan verifikasi untuk mengukur kontribusi pribadi.',

                'info'
            );
        }

        return compact('metrics', 'cards');
    }
}