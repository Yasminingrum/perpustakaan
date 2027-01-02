{{-- Kerangka semua halaman setelah login: menu sesuai peran, pesan, dan isi halaman. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Perpustakaan') – Perpustakaan</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body @class(['halaman-tamu' => ! auth()->check()])>
    <header class="nav">
        <a class="nav__merek" href="{{ url('/') }}">
            @include('partials.logo')
            <span>Perpustakaan</span>
        </a>

        @auth
            {{-- Menu hanya menampilkan halaman yang boleh dibuka oleh peran pengguna --}}
            <nav aria-label="Menu utama">
                <ul class="nav__menu">
                    <li><a href="{{ route('dashboard') }}" @class(['aktif' => request()->routeIs('dashboard')])>Dashboard</a></li>
                    <li><a href="{{ route('katalog.index') }}" @class(['aktif' => request()->routeIs('katalog.*')])>Katalog</a></li>
                    @if (auth()->user()->adalahPetugas())
                        <li><a href="{{ route('peminjaman.index') }}" @class(['aktif' => request()->routeIs('peminjaman.*')])>Peminjaman</a></li>
                        <li><a href="{{ route('koleksi.index') }}" @class(['aktif' => request()->routeIs('koleksi.*')])>Koleksi</a></li>
                        <li><a href="{{ route('jenis-koleksi.index') }}" @class(['aktif' => request()->routeIs('jenis-koleksi.*')])>Jenis</a></li>
                        <li><a href="{{ route('anggota.index') }}" @class(['aktif' => request()->routeIs('anggota.*')])>Anggota</a></li>
                        @if (auth()->user()->adalahPetugasUtama())
                            <li><a href="{{ route('petugas.index') }}" @class(['aktif' => request()->routeIs('petugas.*')])>Petugas</a></li>
                        @endif
                    @else
                        <li><a href="{{ route('pinjaman-saya.index') }}" @class(['aktif' => request()->routeIs('pinjaman-saya.*')])>Pinjaman saya</a></li>
                    @endif
                </ul>
            </nav>

            <div class="nav__akun">
                {{-- Inisial nama sebagai avatar, nama, dan peran pengguna --}}
                <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->nama, 0, 1)) }}</span>
                <span class="nav__pengguna">
                    <span class="nav__nama">{{ auth()->user()->nama }}</span>
                    <span class="nav__peran">{{ auth()->user()->peran->label() }}</span>
                </span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="tombol-teks">Keluar</button>
                </form>
            </div>
        @endauth
    </header>

    <main class="wadah @yield('kelas-wadah')">
        @include('partials.pesan')
        @yield('isi')
    </main>

    <script>
        // Penghapusan data selalu meminta konfirmasi: form dengan atribut data-konfirmasi.
        document.addEventListener('submit', function (event) {
            const pesan = event.target.dataset.konfirmasi; // teks konfirmasi
            if (pesan && !window.confirm(pesan)) { // batal jika pengguna menolak
                event.preventDefault();
            }
        });
    </script>
    @stack('skrip')
</body>
</html>
