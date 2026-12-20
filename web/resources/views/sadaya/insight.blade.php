
@extends('sadaya.layout')

@section('content')

<link
    rel="stylesheet"
    href="{{ asset('css/sadaya-insight.css') }}?v=28"
>

<div class="sadaya-insight">

    {{-- HEADER INSIGHT --}}

    <section class="si-hero">

        <span class="si-tag">
            INTELLIGENT RECOMMENDATION SYSTEM
        </span>

        <h1>
            @if($user->role === 'admin')
                Smart Insight & Rekomendasi
            @else
                Personal Insight
            @endif
        </h1>

        <p>
            @if($user->role === 'admin')

                Analisis otomatis berbasis Data Analytics
                dan Business Intelligence untuk mendukung
                pengambilan keputusan bank sampah.

            @else

                Kenali pola setoran, konsistensi,
                nilai tabungan dan kontribusi pengumpulan
                sampah pribadimu.

            @endif
        </p>

    </section>

    {{-- PESAN ERROR FILTER --}}

    @if($errors->any())

        <div class="error" role="alert">

            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach

        </div>

    @endif

    {{-- STATUS DATA WAREHOUSE --}}

    @if($warehouseWarning)

        <div class="si-notice warning">

            {{ $warehouseWarning }}

        </div>

    @endif

    {{-- FILTER SUMBER DATA DAN PERIODE --}}

    <section class="si-filter">

        <form
            method="get"
            action="{{ route('insight') }}"
        >

            <div class="si-filter-grid">

                <label>

                    Sumber data

                    <select name="source">

                        <option
                            value="historis"
                            @selected($source === 'historis')
                        >
                            Data Historis
                        </option>

                        <option
                            value="aktual"
                            @selected($source === 'aktual')
                        >
                            Data Aktual
                        </option>

                        <option
                            value="demo"
                            @selected($source === 'demo')
                        >
                            Data Demo
                        </option>

                    </select>

                </label>

                <label>

                    Dari tanggal

                    <input
                        type="date"
                        name="from"
                        value="{{ $from }}"
                    >

                </label>

                <label>

                    Sampai tanggal

                    <input
                        type="date"
                        name="to"
                        value="{{ $to }}"
                    >

                </label>

                <button type="submit">

                    Tampilkan Insight

                </button>

            </div>

        </form>

    </section>

    {{-- PENJELASAN SUMBER DATA --}}

    @if($source === 'historis')

        <div class="si-notice">

            <strong>Data historis</strong><br>

            Bersumber dari catatan buku bank sampah.
            Nominal historis tidak otomatis merupakan
            saldo tabungan terverifikasi.

            Rincian jenis dan berat simulasi tidak
            dianggap sebagai hasil penimbangan aktual.

        </div>

    @elseif($source === 'aktual')

        <div class="si-notice">

            <strong>Data aktual</strong><br>

            Analisis menggunakan setoran riil
            yang telah disetujui dan diverifikasi.

            Data pengujian atau demo tidak disertakan.

        </div>

    @else

        <div class="si-notice warning">

            <strong>Data demo</strong><br>

            Data digunakan untuk pengujian sistem
            dan tidak dihitung sebagai kontribusi
            lingkungan aktual.

        </div>

    @endif

    {{-- RINGKASAN INDIKATOR --}}

    <div class="si-metrics">

        @foreach($metrics as $metric)

            <section class="si-metric">

                <small>
                    {{ $metric['label'] }}
                </small>

                <strong>
                    {{ $metric['value'] }}
                </strong>

            </section>

        @endforeach

    </div>

    {{-- HASIL ANALISIS RULE-BASED --}}

    <h2 class="si-section-title">

        Hasil analisis dan rekomendasi

    </h2>

    <p class="si-description">

        Rekomendasi dihasilkan secara otomatis
        berdasarkan kondisi data yang dipilih.

    </p>

    <div class="si-cards">

        @forelse($cards as $card)

            <section class="si-card">

                <span
                    class="si-status {{ $card['level'] }}"
                >

                    @if($card['level'] === 'warning')

                        Perlu perhatian

                    @elseif($card['level'] === 'positive')

                        Informasi kontribusi / positif

                    @else

                        Informasi

                    @endif

                </span>

                <h3>
                    {{ $card['title'] }}
                </h3>

                <div class="si-value">

                    {{ $card['value'] }}

                </div>

                <p>

                    {{ $card['description'] }}

                </p>

                <div class="si-recommendation">

                    <strong>
                        Rekomendasi
                    </strong>

                    {{ $card['recommendation'] }}

                </div>

            </section>

        @empty

            <section class="si-card">

                <h3>Data belum tersedia</h3>

                <p>
                    Belum ada data yang dapat dianalisis
                    pada sumber dan periode yang dipilih.
                </p>

            </section>

        @endforelse

    </div>

    {{-- INFORMASI METODE PENELITIAN --}}

    <section class="si-method">

        <h3>
            Tentang Smart Insight SADAYA
        </h3>

        <p>

            Sistem menggunakan Descriptive Analytics,
            Trend Analysis, deteksi outlier dengan
            Interquartile Range (IQR), dan Rule-Based
            Recommendation untuk menghasilkan
            informasi berdasarkan data yang tersedia.

        </p>

        <p>

            Insight berfungsi sebagai pendukung
            pengambilan keputusan, bukan prediksi
            yang menjamin hasil di masa depan.

            Kontribusi pengumpulan sampah mendukung
            SDGs 12 tentang konsumsi dan produksi
            yang bertanggung jawab.

            Berat pengumpulan tidak otomatis
            menunjukkan berat yang telah didaur ulang.

        </p>

        <div class="si-actions">

            @if($user->role === 'admin')

                <a
                    class="outline"
                    href="{{ route('analytics', array_filter([
                        'source' => $source,
                        'from' => $from,
                        'to' => $to
                    ])) }}"
                >

                    Lihat Analitik

                </a>

                <a
                    class="outline"
                    href="{{ route('deposits') }}"
                >

                    Periksa Setoran

                </a>

            @else

                <a
                    class="outline"
                    href="{{ route('schedule') }}"
                >

                    Lihat Jadwal

                </a>

                <a
                    class="outline"
                    href="{{ route('wallet') }}"
                >

                    Lihat Tabungan

                </a>

            @endif

        </div>

    </section>

</div>

@endsection