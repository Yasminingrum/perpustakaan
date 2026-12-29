{{-- Halaman kelola anggota (FR-20 sampai FR-22). --}}
@extends('layouts.app')

@section('judul', 'Kelola anggota')

@section('isi')
    <div class="kepala-halaman">
        <h1>Kelola anggota</h1>
        <a href="{{ route('anggota.create') }}" class="tombol">Tambah anggota</a>
    </div>

    @if ($anggota->total() === 0)
        <p>Belum ada anggota.</p>
    @else
        <div class="tabel-gulir">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Nomor</th>
                        <th scope="col">Nama</th>
                        <th scope="col">Email</th>
                        <th scope="col">Telepon</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($anggota as $item)
                        <tr>
                            <td>{{ $item->nomor_anggota }}</td>
                            <td>{{ $item->nama }}</td>
                            <td>{{ $item->user->email }}</td>
                            <td>{{ $item->telepon ?? '–' }}</td>
                            <td class="aksi">
                                <a href="{{ route('anggota.edit', $item) }}" class="tombol tombol--garis tombol--kecil">Ubah</a>
                                <form method="POST" action="{{ route('anggota.destroy', $item) }}"
                                    data-konfirmasi="Hapus anggota {{ $item->label() }} beserta akunnya?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="tombol tombol--bahaya tombol--kecil">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $anggota->links('partials.paginasi') }}
    @endif
@endsection
