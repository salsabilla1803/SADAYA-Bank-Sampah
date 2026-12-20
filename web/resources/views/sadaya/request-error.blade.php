@extends('sadaya.layout')
@section('content')
<section class="card auth"><h1>{{ $status === 419 ? 'Sesi formulir berakhir' : 'Terlalu banyak percobaan' }}</h1>
<p class="error" role="alert">{{ $status === 419 ? 'Muat ulang formulir sebelum mengirim kembali. Pastikan cookie browser diizinkan.' : 'Tunggu sekitar satu menit sebelum mencoba kembali.' }}</p>
<a class="button wide" href="{{ route($target, [], false) }}">Kembali ke {{ $target === 'register' ? 'Daftar' : 'Masuk' }}</a></section>
@endsection
