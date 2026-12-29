{{-- Katalog koleksi untuk anggota dan petugas (FR-04, FR-05, Gambar 4.2 dan 4.3). --}}
@extends('layouts.app')

@section('judul', 'Katalog koleksi')

@section('isi')
    <h1>Katalog koleksi</h1>

    <form method="GET" action="{{ route('katalog.index') }}" class="form-cari" role="search">
        <label for="cari" class="sr-only">Cari judul atau pengarang</label>
        <input type="search" id="cari" name="cari" value="{{ $cari }}" placeholder="Cari judul atau pengarang">
        <button type="submit" class="tombol">Cari</button>
        @if ($cari !== '')
            <a href="{{ route('katalog.index') }}" class="tombol tombol--garis">Tampilkan semua</a>
        @endif
    </form>

    @if ($koleksi->total() === 0)
        <p>{{ $cari !== '' ? 'Koleksi tidak ditemukan.' : 'Belum ada koleksi.' }}</p>
    @else
        <p class="redup kecil">
            Menampilkan {{ $koleksi->firstItem() }}–{{ $koleksi->lastItem() }} dari {{ $koleksi->total() }} koleksi
        </p>

        {{-- Tabel untuk layar laptop --}}
        <div class="tabel-gulir tabel-katalog">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Kode</th>
                        <th scope="col">Judul</th>
                        <th scope="col">Pengarang</th>
                        <th scope="col">Penerbit</th>
                        <th scope="col">Tahun</th>
                        <th scope="col">Jenis</th>
                        <th scope="col">Tersedia</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($koleksi as $item)
                        <tr>
                            <td>{{ $item->kode }}</td>
                            <td>{{ $item->judul }}</td>
                            <td>{{ $item->pengarang }}</td>
                            <td>{{ $item->penerbit ?? '–' }}</td>
                            <td>{{ $item->tahun ?? '–' }}</td>
                            <td>{{ $item->jenis->label() }}</td>
                            <td>@include('katalog.tersedia', ['item' => $item])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Kartu untuk layar HP --}}
        <ul class="daftar-kartu">
            @foreach ($koleksi as $item)
                <li class="kartu">
                    <div class="kartu__judul">{{ $item->judul }}</div>
                    <div>{{ $item->pengarang }}</div>
                    <div class="redup kecil">
                        {{ $item->kode }} · {{ $item->jenis->label() }}@if ($item->tahun) · {{ $item->tahun }}@endif
                        @if ($item->penerbit) · {{ $item->penerbit }}@endif
                    </div>
                    <div>Tersedia: @include('katalog.tersedia', ['item' => $item])</div>
                </li>
            @endforeach
        </ul>

        {{ $koleksi->links('partials.paginasi') }}
    @endif
@endsection
