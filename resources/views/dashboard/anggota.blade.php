{{-- Dashboard anggota: koleksi yang sedang dipinjam dan rekomendasi (FR-33, FR-34). --}}
@extends('layouts.app')

@section('judul', 'Dashboard')

@section('isi')
    <h1>Halo, {{ $anggota->nama }}</h1>

    <div class="kepala-halaman">
        <h2>Sedang dipinjam</h2>
        <a href="{{ route('pinjaman-saya.index') }}" class="tombol tombol--garis">Pinjaman saya</a>
    </div>

    @if ($pinjaman->isEmpty())
        <p>Tidak ada koleksi yang sedang dipinjam.</p>
    @else
        <ul class="daftar-polos">
            @foreach ($pinjaman as $detail)
                <li class="kartu">
                    <div class="kartu__judul">{{ $detail->koleksi->judul }}</div>
                    <div class="redup kecil">Harus kembali {{ $detail->peminjaman->tanggal_harus_kembali->format('d/m/Y') }}</div>
                    <div>@include('partials.tanda-jatuh-tempo', ['peminjaman' => $detail->peminjaman])</div>
                </li>
            @endforeach
        </ul>
    @endif

    <h2>Rekomendasi untuk Anda</h2>

    @if ($rekomendasi->isEmpty())
        <p>Belum ada rekomendasi.</p>
    @else
        <ul class="daftar-polos daftar-grid">
            @foreach ($rekomendasi as $item)
                <li class="kartu">
                    <div class="kartu__judul">{{ $item->judul }}</div>
                    <div>{{ $item->pengarang }}</div>
                    <div class="redup kecil">{{ $item->jenis->nama }}@if ($item->tahun) · {{ $item->tahun }}@endif</div>
                    <div>Tersedia: @include('katalog.tersedia', ['item' => $item])</div>
                </li>
            @endforeach
        </ul>
    @endif

    <p><a href="{{ route('katalog.index') }}">Lihat katalog lengkap</a></p>
@endsection
