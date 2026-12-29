{{-- Daftar peminjaman dari yang terbaru beserta statusnya (FR-10, FR-15, Gambar 4.5). --}}
@extends('layouts.app')

@section('judul', 'Daftar peminjaman')

@section('isi')
    <div class="kepala-halaman">
        <h1>Daftar peminjaman</h1>
        <a href="{{ route('peminjaman.create') }}" class="tombol">Catat peminjaman</a>
    </div>

    @if ($peminjaman->total() === 0)
        <p>Belum ada peminjaman.</p>
    @else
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
