{{-- Kerangka halaman galat. Tidak memakai session atau basis data agar tetap tampil saat MySQL mati (RNF-09). --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $kode }} – Perpustakaan</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="halaman-tamu">
    <header class="nav">
        <a class="nav__merek" href="{{ url('/') }}">
            @include('partials.logo')
            <span>Perpustakaan</span>
        </a>
    </header>
    <main class="wadah wadah--sempit">
        <div class="kode-galat" aria-hidden="true">{{ $kode }}</div>
        <h1>{{ $judul }}</h1>
        <p>{{ $pesan }}</p>
        <p class="redup kecil">Kode galat: {{ $kode }}</p>
        <a href="{{ url('/') }}" class="tombol">Kembali ke halaman awal</a>
    </main>
</body>
</html>
