{{-- Pesan berhasil dan pesan galat umum dari session. --}}
@if (session('sukses'))
    <div class="kotak-pesan kotak-pesan--sukses" role="status">{{ session('sukses') }}</div>
@endif

@if (session('galat'))
    <div class="kotak-pesan kotak-pesan--galat" role="alert">{{ session('galat') }}</div>
@endif
