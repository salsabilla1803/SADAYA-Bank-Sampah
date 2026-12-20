
@extends('sadaya.layout')

@section('content')

<link
    rel="stylesheet"
    href="{{ asset('css/sadaya-ai.css') }}?v=28"
>

<div class="section-head">

    <div>
        <h1>Ajukan setoran sampah</h1>

        <p class="muted">
            Pilih jenis, masukkan berat pengajuan,
            dan unggah foto. Gunakan AI untuk
            membantu identifikasi jenis sampah.
        </p>
    </div>

    <a
        class="outline"
        href="{{ route('deposits') }}"
    >
        Kembali
    </a>

</div>

@if($errors->any())

    <div class="error" role="alert">

        @foreach($errors->all() as $e)
            <p>{{ $e }}</p>
        @endforeach

        <p>
            Silakan pilih ulang foto sebelum mengirim.
        </p>

    </div>

@endif

@if(!$session)

    <section class="card">

        <h2>Belum ada sesi dibuka</h2>

        <p>
            Pengajuan hanya dapat dilakukan pada
            tanggal pengumpulan saat Admin membuka sesi.
        </p>

        <a
            class="outline"
            href="{{ route('schedule') }}"
        >
            Lihat jadwal
        </a>

    </section>

@elseif($existing)

    <section class="card">

        <h2>Pengajuan sudah tersedia</h2>

        <p>
            Satu pengajuan per warga per sesi.
            Lihat status dan rincian pengajuan sebelumnya.
        </p>

        <a
            class="button"
            href="{{ route('deposits.show',$existing->id) }}"
        >
            Lihat pengajuan
        </a>

    </section>

@elseif($kinds->isEmpty())

    <section class="card">

        <h2>Tarif resmi belum tersedia</h2>

        <p>
            Hubungi Admin untuk menetapkan
            harga sampah yang berlaku.
        </p>

        <a
            class="outline"
            href="{{ route('prices') }}"
        >
            Lihat harga
        </a>

    </section>

@else

    {{-- INFORMASI SESI SETORAN --}}

    <section class="deposit-session">

        <div>

            <span class="tag">Sesi dibuka</span>

            <h2>
                {{ \Carbon\Carbon::parse(
                    $session->tanggal
                )->format('d/m/Y') }}
            </h2>

            <p>
                {{ $session->lokasi
                    ?? 'Lokasi belum dicatat' }}
                ·
                {{ substr(
                    $session->jam_mulai ?? '',0,5
                ) }}
                –
                {{ substr(
                    $session->jam_selesai ?? '',0,5
                ) }}
                WIB
            </p>

        </div>

        <span class="status">
            {{ $session->kode_sesi }}
        </span>

    </section>

    {{-- FORM PENGAJUAN SETORAN --}}

    <form
        method="post"
        enctype="multipart/form-data"
        action="{{ route('deposits.store') }}"
        data-deposit-form
        data-ai-url="{{ route('sadaya.ai.predict') }}"
    >

        @csrf

        <input
            type="hidden"
            name="sesi_id"
            value="{{ $session->id }}"
        >

        <div class="deposit-grid">

            <section class="card">

                <div class="section-head">

                    <div>

                        <h2>Rincian sampah</h2>

                        <p class="muted">
                            Maksimal 5 jenis,
                            masing-masing satu foto.
                        </p>

                    </div>

                </div>

                <div data-items>

                    @foreach(old('items',[[]]) as $i=>$item)

                        <div
                            class="deposit-item"
                            data-item
                        >

                            <div class="section-head">

                                <h3 data-item-title>
                                    Jenis {{ $loop->iteration }}
                                </h3>

                                <button
                                    type="button"
                                    class="outline"
                                    data-remove
                                >
                                    Hapus
                                </button>

                            </div>

                            {{-- JENIS SAMPAH --}}

                            <label>

                                Jenis sampah

                                <select
                                    name="items[{{ $i }}][jenis_id]"
                                    required
                                    data-kind
                                >

                                    <option value="">
                                        Pilih jenis
                                    </option>

                                    @foreach($kinds as $kind)

                                        <option
                                            value="{{ $kind->id }}"
                                            data-rate="{{ $kind->rate }}"
                                            data-ai-category="{{ $kind->nama }}"
                                            @selected(
                                                ($item['jenis_id']??null)
                                                == $kind->id
                                            )
                                        >
                                            {{ ucfirst($kind->nama) }}
                                            —
                                            Rp{{ number_format(
                                                $kind->rate,
                                                0,',','.'
                                            ) }}/kg
                                        </option>

                                    @endforeach

                                </select>

                            </label>

                            {{-- BERAT PENGAJUAN --}}

                            <label>

                                Berat pengajuan (kg)

                                <input
                                    type="number"
                                    name="items[{{ $i }}][berat]"
                                    min="0.01"
                                    max="1000"
                                    step="0.01"
                                    required
                                    value="{{ $item['berat']??'' }}"
                                    data-weight
                                    placeholder="0.00"
                                >

                            </label>

                            {{-- FOTO SAMPAH --}}

                            <label>

                                Foto sampah

                                <input
                                    type="file"
                                    name="items[{{ $i }}][foto]"
                                    accept="image/jpeg,image/png,image/webp"
                                    required
                                    data-photo
                                >

                            </label>

                            <small>
                                JPG, PNG atau WebP.
                                Maksimal 2 MB per foto.
                            </small>

                            <img
                                class="deposit-preview"
                                data-preview
                                alt="Preview foto"
                                hidden
                            >

                            {{-- FITUR AI BARU --}}

                            @if(config('sadaya_ai.enabled'))
                                <x-waste-ai />
                            @endif

                            {{-- ESTIMASI NILAI EXISTING --}}

                            <div class="deposit-subtotal">

                                <span>Estimasi nilai</span>

                                <strong data-subtotal>
                                    Rp0
                                </strong>

                            </div>

                        </div>

                    @endforeach

                </div>

                <button
                    class="outline"
                    type="button"
                    data-add
                >
                    + Tambah jenis sampah
                </button>

            </section>

            {{-- RINGKASAN PENGAJUAN --}}

            <aside>

                <section class="card deposit-summary">

                    <h2>Ringkasan pengajuan</h2>

                    <p class="muted">
                        Harga resmi sesuai tanggal sesi.
                    </p>

                    <div class="deposit-subtotal">

                        <span>Total estimasi</span>

                        <strong data-total>
                            Rp0
                        </strong>

                    </div>

                    <p class="footnote">
                        Nilai final menunggu penimbangan
                        dan verifikasi Admin. Tarif dihitung
                        ulang oleh server saat dikirim.
                    </p>

                    @if($user->is_demo)

                        <p class="notice">
                            Akun demo: pengajuan otomatis
                            ditandai demo.
                        </p>

                    @else

                        <label class="deposit-check">

                            <input
                                type="checkbox"
                                name="demo"
                                value="1"
                                @checked(old('demo'))
                            >

                            Pengajuan untuk pengujian (demo)

                        </label>

                    @endif

                    <button
                        type="submit"
                        class="button wide"
                    >
                        Kirim pengajuan
                    </button>

                </section>

            </aside>

        </div>

    </form>

    {{-- TEMPLATE PENAMBAHAN JENIS SAMPAH --}}

    <template data-item-template>

        <div class="deposit-item" data-item>

            <div class="section-head">

                <h3 data-item-title>Jenis</h3>

                <button
                    type="button"
                    class="outline"
                    data-remove
                >
                    Hapus
                </button>

            </div>

            <label>

                Jenis sampah

                <select required data-kind>

                    <option value="">
                        Pilih jenis
                    </option>

                    @foreach($kinds as $kind)

                        <option
                            value="{{ $kind->id }}"
                            data-rate="{{ $kind->rate }}"
                            data-ai-category="{{ $kind->nama }}"
                        >
                            {{ ucfirst($kind->nama) }}
                            —
                            Rp{{ number_format(
                                $kind->rate,
                                0,',','.'
                            ) }}/kg
                        </option>

                    @endforeach

                </select>

            </label>

            <label>

                Berat pengajuan (kg)

                <input
                    type="number"
                    min="0.01"
                    max="1000"
                    step="0.01"
                    required
                    data-weight
                    placeholder="0.00"
                >

            </label>

            <label>

                Foto sampah

                <input
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    required
                    data-photo
                >

            </label>

            <small>
                JPG, PNG atau WebP.
                Maksimal 2 MB per foto.
            </small>

            <img
                class="deposit-preview"
                data-preview
                alt="Preview foto"
                hidden
            >

            {{-- AI UNTUK ITEM BARU --}}

            @if(config('sadaya_ai.enabled'))
                <x-waste-ai />
            @endif

            <div class="deposit-subtotal">

                <span>Estimasi nilai</span>

                <strong data-subtotal>
                    Rp0
                </strong>

            </div>

        </div>

    </template>

    {{-- JAVASCRIPT AI --}}

    @if(config('sadaya_ai.enabled'))

        <script
            src="{{ asset('js/sadaya-ai.js') }}?v=28"
            defer
        ></script>

    @endif

@endif

@endsection