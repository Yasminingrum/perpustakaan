{{-- Daftar peminjaman dari yang terbaru beserta statusnya, dengan pencarian anggota dan filter status (FR-10, FR-15, Gambar 4.5). --}}
@extends('layouts.app')

@section('judul', 'Daftar peminjaman')

@section('isi')
    <div class="kepala-halaman">
        <h1>Daftar peminjaman</h1>
        <div class="grup-tombol">
            <a href="{{ route('peminjaman.riwayat') }}" class="tombol tombol--garis">Riwayat perubahan</a>
            <a href="{{ route('peminjaman.create') }}" class="tombol">Catat peminjaman</a>
        </div>
    </div>

    <form method="GET" action="{{ route('peminjaman.index') }}" class="form-cari" role="search">
        <label for="cari" class="sr-only">Cari nomor atau nama anggota</label>
        <input type="search" id="cari" name="cari" value="{{ $filter['cari'] }}" placeholder="Cari nomor atau nama anggota">

        <label for="status" class="sr-only">Status</label>
        <select id="status" name="status">
            <option value="">Semua status</option>
            @foreach ($pilihanStatus as $nilai => $label)
                <option value="{{ $nilai }}" @selected($filter['status'] === $nilai)>{{ $label }}</option>
            @endforeach
        </select>

        <button type="submit" class="tombol">Cari</button>
        @if ($adaFilter)
            <a href="{{ route('peminjaman.index') }}" class="tombol tombol--garis">Hapus filter</a>
        @endif
    </form>

    @if ($peminjaman->total() === 0)
        <p>{{ $adaFilter ? 'Peminjaman tidak ditemukan.' : 'Belum ada peminjaman.' }}</p>
    @else
        <p class="redup kecil">
            Menampilkan {{ $peminjaman->firstItem() }}–{{ $peminjaman->lastItem() }} dari {{ $peminjaman->total() }} peminjaman
        </p>

        <div class="tabel-gulir">
            <table>
                <thead>
                    <tr>
                        <th scope="col">No.</th>
                        <th scope="col">Anggota</th>
                        <th scope="col">Koleksi</th>
                        <th scope="col">Tanggal pinjam</th>
                        <th scope="col">Harus kembali</th>
                        <th scope="col">Status</th>
                        <th scope="col"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($peminjaman as $item)
                        @php($status = $item->status())
                        <tr>
                            <td>{{ $peminjaman->firstItem() + $loop->index }}</td>
                            <td>{{ $item->anggota->label() }}</td>
                            <td>{{ $item->koleksi_count }} koleksi</td>
                            <td>{{ $item->tanggal_pinjam->format('d/m/Y') }}</td>
                            <td>{{ $item->tanggal_harus_kembali->format('d/m/Y') }}</td>
                            <td><span class="lencana lencana--{{ $status->value }}">{{ $status->label() }}</span></td>
                            <td><a href="{{ route('peminjaman.show', $item) }}">Lihat</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $peminjaman->links('partials.paginasi') }}
    @endif
@endsection
