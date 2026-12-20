
@extends('sadaya.layout')

@section('content')

<style>
    /* Perbaikan khusus mobile dan touchscreen */
    @media (max-width: 760px), (hover: none) and (pointer: coarse) {

        section.auth {
            position: relative;
            width: 100%;
            max-width: 460px;
            box-sizing: border-box;
            margin: 16px auto;
            padding: 20px;
            overflow: visible;
            pointer-events: auto !important;
        }

        section.auth form {
            position: relative;
            display: block;
            width: 100%;
            overflow: visible;
            pointer-events: auto !important;
        }

        section.auth label {
            display: block;
            margin-top: 14px;
            margin-bottom: 6px;
        }

        section.auth input:not([type="hidden"]) {
            display: block;
            width: 100%;
            min-height: 48px;
            padding: 12px;
            font-size: 16px !important;
            box-sizing: border-box;
            border-radius: 8px;
            pointer-events: auto !important;
            -webkit-user-select: text;
            user-select: text;
        }

        section.auth .password-row {
            position: relative;
            display: flex;
            align-items: center;
            gap: 8px;
            width: 100%;
        }

        section.auth .password-row input {
            flex: 1;
            min-width: 0;
        }

        section.auth .password-toggle {
            flex-shrink: 0;
            min-width: 55px;
            min-height: 48px;
            font-size: 14px;
            cursor: pointer;
            touch-action: manipulation;
            pointer-events: auto !important;
        }

        section.auth .auth-submit {
            position: relative;
            display: block !important;
            width: 100% !important;
            min-height: 52px !important;
            margin-top: 20px;
            padding: 14px 18px;
            box-sizing: border-box;
            border-radius: 10px;
            font-size: 16px !important;
            font-weight: 600;
            text-align: center;
            cursor: pointer;
            opacity: 1 !important;
            pointer-events: auto !important;
            touch-action: manipulation;
            -webkit-appearance: none;
            appearance: none;
            -webkit-tap-highlight-color: transparent;
        }

        section.auth .auth-submit:active {
            opacity: 0.85 !important;
        }

        section.auth .auth-error {
            display: block !important;
            position: relative;
            padding: 14px;
            margin-bottom: 16px;
            color: #991b1b;
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 8px;
            font-size: 14px;
            overflow-wrap: anywhere;
        }

        section.auth .auth-error ul {
            margin: 8px 0 0;
            padding-left: 20px;
        }

        section.auth .auth-switch {
            margin-top: 18px;
            text-align: center;
        }

        section.auth .auth-switch a {
            display: inline-flex;
            min-height: 44px;
            align-items: center;
            justify-content: center;
            pointer-events: auto !important;
            touch-action: manipulation;
        }
    }
</style>

<section class="card auth" aria-labelledby="auth-title">

    <h1 id="auth-title">
        {{ $mode === 'login' ? 'Masuk' : 'Daftar Warga' }}
    </h1>

    <p class="muted">
        {{ $mode === 'login'
            ? 'Masuk ke akun SADAYA.'
            : 'Lengkapi data untuk mendaftar.' }}
    </p>

    {{-- Pesan kesalahan dari Laravel --}}
    @if($errors->any())
        <div class="error auth-error" role="alert">

            <strong>
                {{ $mode === 'login'
                    ? 'Gagal masuk'
                    : 'Pendaftaran belum berhasil' }}
            </strong>

            <ul>
                @foreach($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>

        </div>
    @endif

    {{-- Pesan keberhasilan --}}
    @if(session('success'))
        <div class="success" role="status">
            {{ session('success') }}
        </div>
    @endif

    {{-- Native HTML form, tanpa JavaScript submit --}}
    <form
        id="sadaya-auth-form"
        method="POST"
        action="{{ route($mode . '.submit', [], false) }}"
        accept-charset="UTF-8"
        novalidate
    >

        @csrf

        @if($mode === 'register')

            <label for="nama">Nama</label>

            <input
                id="nama"
                name="nama"
                type="text"
                value="{{ old('nama') }}"
                maxlength="100"
                autocomplete="name"
                required
            >

            <label for="email">Email</label>

            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                autocomplete="email"
            >

            <label for="no_hp">Nomor HP (opsional)</label>

            <input
                id="no_hp"
                name="no_hp"
                type="tel"
                value="{{ old('no_hp') }}"
                maxlength="25"
                autocomplete="tel"
                inputmode="tel"
            >

        @endif

        <label for="username">Username</label>

        <input
            id="username"
            name="username"
            type="text"
            value="{{ old('username') }}"
            autocomplete="username"
            autocapitalize="none"
            autocorrect="off"
            spellcheck="false"
            maxlength="50"
            required
            @if($errors->has('username'))
                aria-invalid="true"
            @endif
        >

        <label for="password">Password</label>

        <div class="password-row">

            <input
                id="password"
                name="password"
                type="password"
                autocomplete="{{ $mode === 'login'
                    ? 'current-password'
                    : 'new-password' }}"
                maxlength="{{ $mode === 'login' ? 255 : 72 }}"
                autocapitalize="none"
                autocorrect="off"
                spellcheck="false"
                @if($mode === 'register')
                    minlength="10"
                @endif
                @if($errors->has('password'))
                    aria-invalid="true"
                @endif
                required
            >

            <button
                id="sadaya-password-toggle"
                type="button"
                class="outline password-toggle"
                aria-controls="password"
                aria-pressed="false"
                hidden
            >
                Lihat
            </button>

        </div>

        @if($mode === 'register')

            <label for="password_confirmation">
                Ulangi password
            </label>

            <input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                autocomplete="new-password"
                minlength="10"
                maxlength="72"
                required
            >

            <p class="muted">
                Minimal 10 karakter.
                Akun perlu diaktifkan admin.
            </p>

        @endif

        {{-- Tombol submit HTML standar --}}
        <button
            id="sadaya-auth-submit"
            type="submit"
            form="sadaya-auth-form"
            class="button wide auth-submit"
        >
            {{ $mode === 'login' ? 'Masuk' : 'Daftar' }}
        </button>

    </form>

    <p class="auth-switch">

        <a href="{{ route(
            $mode === 'login' ? 'register' : 'login',
            [],
            false
        ) }}">
            {{ $mode === 'login'
                ? 'Belum punya akun? Daftar'
                : 'Sudah punya akun? Masuk' }}
        </a>

    </p>

</section>

<script>
(function () {
    'use strict';

    // JavaScript hanya untuk melihat password.
    // Tidak menangani atau menghalangi submit form.

    var password = document.getElementById('password');
    var toggle = document.getElementById(
        'sadaya-password-toggle'
    );

    if (password && toggle) {
        toggle.removeAttribute('hidden');

        toggle.addEventListener('click', function () {
            var visible = password.type === 'password';

            password.type = visible ? 'text' : 'password';

            toggle.textContent = visible
                ? 'Sembunyi'
                : 'Lihat';

            toggle.setAttribute(
                'aria-pressed',
                visible ? 'true' : 'false'
            );
        });
    }
})();
</script>

@endsection
