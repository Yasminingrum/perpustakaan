{{-- Seluruh riwayat perubahan dan pembatalan peminjaman, dari yang terbaru. --}}
@extends('layouts.app')

@section('judul', 'Riwayat perubahan peminjaman')

@section('isi')
    <div class="kepala-halaman">
        <h1>Riwayat perubahan peminjaman</h1>
        <a href="{{ route('peminjaman.index') }}" class="tombol tombol--garis">Kembali ke daftar</a>
    </div>

    @if ($riwayat->total() === 0)
        <p>Belum ada peminjaman yang diubah atau dibatalkan.</p>
    @else
        @include('peminjaman.tabel-riwayat', ['riwayat' => $riwayat, 'tampilkanPeminjaman' => true])

        {{ $riwayat->links('partials.paginasi') }}
    @endif
@endsection
