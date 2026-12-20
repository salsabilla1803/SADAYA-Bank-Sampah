@extends('sadaya.layout')
@section('content')
<div class="section-head"><div><h1>{{ $row?'Edit jadwal':'Tambah jadwal' }}</h1><p class="muted">Atur waktu dan lokasi pengumpulan (WIB).</p></div><a class="outline" href="{{ route('schedule') }}">Kembali</a></div>
@if($errors->any())<div class="error">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
<section class="card"><form method="post" action="{{ $row?route('schedule.update',$row->id):route('schedule.store') }}">@csrf
<label>Tanggal<input type="date" name="tanggal" required min="{{ \App\Support\SadayaSchedule::today()->toDateString() }}" value="{{ old('tanggal',$row?->tanggal) }}"></label><div class="analytics-grid"><label>Jam mulai<input type="time" name="jam_mulai" required value="{{ old('jam_mulai',substr($row?->jam_mulai??'08:00',0,5)) }}"></label><label>Jam selesai<input type="time" name="jam_selesai" required value="{{ old('jam_selesai',substr($row?->jam_selesai??'11:00',0,5)) }}"></label></div><label>Lokasi<input name="lokasi" required maxlength="200" value="{{ old('lokasi',$row?->lokasi) }}"></label><label>Catatan<input name="keterangan" maxlength="255" value="{{ old('keterangan',$row?->keterangan) }}"></label><p class="muted">Pengingat otomatis H-3, H-1 dan hari pelaksanaan untuk Admin dan Warga saat website dibuka.</p><button class="button">Simpan jadwal</button></form></section>
@endsection
