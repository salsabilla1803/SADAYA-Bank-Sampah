<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><title>SADAYA</title><link rel="stylesheet" href="{{ asset('css/sadaya.css') }}?v=28"><script defer src="{{ asset('js/sadaya.js') }}?v=28"></script><script defer src="{{ asset('js/deposits.js') }}?v=28"></script><script defer src="{{ asset('js/mobile.js') }}?v=28"></script><link rel="stylesheet" href="{{ asset('css/mobile.css') }}?v=28"></head>
<body class="{{ !empty($user) ? 'signed' : 'guest' }}">
@if(!empty($user))
@php

$menu = [
    'dashboard' => ['Dashboard', 'home'],
    'deposits' => ['Setoran sampah', 'layers'],
    'history' => ['Riwayat pengumpulan', 'history'],
    'schedule' => ['Jadwal pengumpulan', 'calendar']
];

if ($user->role === 'admin') {

    $menu += [
        'members' => ['Data Warga', 'user'],
        'analytics' => ['Analitik & BI', 'chart'],
        'insight' => ['Smart Insight', 'bulb'],
        'notifications' => ['Notifikasi', 'bell']
    ];

} else {

    $menu += [
        'insight' => ['Personal Insight', 'bulb']
    ];

}

$menu += [
    'prices' => ['Jenis & harga sampah', 'layers'],
    'notifications' => ['Notifikasi', 'bell']
];

$menu += [
    'wallet' => ['Tabungan & pencairan', 'wallet']
];

$menu += [
    'profile' => ['Profil akun', 'user']
];

@endphp
<aside class="sidebar" id="sidebar"><a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark">@include('sadaya.logo')</span><span class="brand-copy">SADAYA<small>Bank Sampah PKK<br>Kelurahan Made</small></span></a><nav aria-label="Menu utama"><span class="nav-label">PENGELOLAAN</span>@foreach($menu as $key=>$item)<a class="{{ (request()->routeIs($key)||request()->routeIs($key.'.*'))?'active':'' }}" href="{{ route($key) }}">@include('sadaya.icon',['icon'=>$item[1]])<span>{{ $item[0] }}</span></a>@endforeach</nav><form method="post" action="{{ route('logout') }}">@csrf<button class="side-logout">@include('sadaya.icon',['icon'=>'exit']) Keluar</button></form></aside>
<button class="menu-backdrop" type="button" data-menu-backdrop aria-label="Tutup menu" hidden></button><header class="topbar"><button type="button" class="mobile-toggle" aria-label="Buka menu" aria-expanded="false" data-menu>@include('sadaya.icon',['icon'=>'menu'])</button><a class="mobile-brand" href="{{ route('dashboard') }}">@include('sadaya.logo')<span>SADAYA<small>Bank Sampah PKK Kelurahan Made</small></span></a><strong class="desktop-title">{{ $menu[request()->route()->getName()][0]??'SADAYA' }}</strong><div class="account">@if(!empty($user))<a class="bell" href="{{ route('notifications') }}" aria-label="Notifikasi">@include('sadaya.icon',['icon'=>'bell'])@php($noticeCount=\App\Support\SadayaSchedule::reminders()->count()+($user->role==='admin'?\Illuminate\Support\Facades\DB::table('users')->where('role','warga')->where('status_verifikasi','menunggu')->count()+\Illuminate\Support\Facades\DB::table('setoran')->where('status_setoran','pending')->count()+\Illuminate\Support\Facades\DB::table('pencairan')->where('status_pencairan','pending')->count():0)) @if($noticeCount>0)<span>{{ $noticeCount }}</span>@endif</a>@endif<details class="account-menu"><summary><span class="avatar">{{ strtoupper(substr($user->nama,0,2)) }}</span><div class="account-name"><strong>{{ $user->nama }}</strong><small>{{ $user->role==='admin'?'Pengurus bank sampah':'Warga SADAYA' }}</small></div>@include('sadaya.icon',['icon'=>'chevron'])</summary><div class="account-dropdown"><a href="{{ route('profile') }}">Profil & pengaturan</a><a href="{{ route('profile') }}#password">Ganti password</a><form method="post" action="{{ route('logout') }}">@csrf<button>Keluar</button></form></div></details></div></header>

<nav class="mobile-nav" aria-label="Menu HP">

    @foreach(
        (
            $user->role === 'admin'

            ? [
                'dashboard' => 'Beranda',
                'schedule' => 'Jadwal',
                'analytics' => 'Analitik',
                'insight' => 'Insight',
                'profile' => 'Akun'
            ]

            : [
                'dashboard' => 'Beranda',
                'deposits' => 'Setoran',
                'schedule' => 'Jadwal',
                'insight' => 'Insight',
                'profile' => 'Akun'
            ]
        )
        as $key => $label
    )

        <a
            class="{{ (
                request()->routeIs($key)
                || request()->routeIs($key.'.*')
            ) ? 'active' : '' }}"

            href="{{ route($key) }}"
        >

            @include(
                'sadaya.icon',
                ['icon' => $menu[$key][1]]
            )

            {{ $label }}

        </a>

    @endforeach

</nav>

@else
<header class="guest-header"><a class="brand" href="{{ route('home') }}">SADAYA</a><nav><a href="{{ route('login') }}">Masuk</a><a class="button" href="{{ route('register') }}">Daftar</a></nav></header>
@endif
<main>@if(session('notice'))<p class="notice" role="status">{{ session('notice') }}</p>@endif @yield('content')</main><footer>SADAYA &middot; Bank Sampah PKK Kelurahan Made</footer></body></html>
