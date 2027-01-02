{{-- Halaman login (FR-01, Gambar 4.2). --}}
@extends('layouts.app')

@section('judul', 'Masuk')
@section('kelas-wadah', 'wadah--sempit')

@section('isi')
    <div class="kepala-login">
        @include('partials.logo')
        <h1>Masuk</h1>
        <p class="redup kecil">Masuk dengan email dan password akun perpustakaan Anda.</p>
    </div>

    <form method="POST" action="{{ url('/login') }}" novalidate>
        @csrf

        <div @class(['isian', 'isian--salah' => $errors->has('email')])>
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username" autofocus>
            @error('email') <div class="pesan-galat">{{ $message }}</div> @enderror
        </div>

        <div @class(['isian', 'isian--salah' => $errors->has('password')])>
            <label for="password">Password</label>
            <input type="password" id="password" name="password" autocomplete="current-password">
            @error('password') <div class="pesan-galat">{{ $message }}</div> @enderror
        </div>

        <button type="submit" class="tombol tombol--penuh" id="tombol-masuk">Masuk</button>
    </form>

    @if ($akunUji !== [])
        {{-- Tombol isi cepat akun uji, hanya tampil saat APP_ENV=local --}}
        <div class="akun-uji">
            <p class="petunjuk">Isi cepat akun uji (hanya di lingkungan lokal):</p>
            <div class="akun-uji__daftar">
                @foreach ($akunUji as $akun)
                    <button type="button" class="gelembung"
                        data-email="{{ $akun['email'] }}" data-password="{{ $akun['password'] }}"
                        title="{{ $akun['email'] }}">{{ $akun['label'] }}</button>
                @endforeach
            </div>
        </div>
    @endif
@endsection

@push('skrip')
    <script>
        // Klik gelembung: isi email dan password, lalu fokus ke tombol Masuk.
        document.querySelectorAll('.gelembung').forEach(function (gelembung) {
            gelembung.addEventListener('click', function () {
                document.getElementById('email').value = gelembung.dataset.email;
                document.getElementById('password').value = gelembung.dataset.password;
                document.querySelectorAll('.gelembung').forEach((g) => g.classList.remove('gelembung--aktif'));
                gelembung.classList.add('gelembung--aktif'); // tandai akun yang dipilih
                document.getElementById('tombol-masuk').focus(); // tinggal tekan Enter atau klik Masuk
            });
        });
    </script>
@endpush
