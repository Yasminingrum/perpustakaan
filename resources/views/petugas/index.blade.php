{{-- Halaman kelola akun petugas untuk petugas utama (FR-27, FR-28, FR-29). --}}
@extends('layouts.app')

@section('judul', 'Kelola petugas')

@section('isi')
    <div class="kepala-halaman">
        <h1>Kelola petugas</h1>
        <a href="{{ route('petugas.create') }}" class="tombol">Tambah petugas</a>
    </div>

    <div class="tabel-gulir">
        <table>
            <thead>
                <tr>
                    <th scope="col">Nama</th>
                    <th scope="col">Email</th>
                    <th scope="col">Peran</th>
                    <th scope="col">Status</th>
                    <th scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($petugas as $item)
                    @php($akunSendiri = $item->is(auth()->user()))
                    <tr>
                        <td>{{ $item->nama }}@if ($akunSendiri) <span class="redup kecil">(Anda)</span>@endif</td>
                        <td>{{ $item->email }}</td>
                        <td>{{ $item->peran->label() }}</td>
                        <td>
                            <span @class(['lencana', 'lencana--selesai' => $item->aktif, 'lencana--habis' => ! $item->aktif])>
                                {{ $item->aktif ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="aksi">
                            <a href="{{ route('petugas.edit', $item) }}" class="tombol tombol--garis tombol--kecil">Ubah</a>
                            @unless ($akunSendiri)
                                {{-- Akun sendiri tidak dapat dinonaktifkan atau dihapus --}}
                                <form method="POST" action="{{ route('petugas.status', $item) }}"
                                    @if ($item->aktif) data-konfirmasi="Nonaktifkan akun {{ $item->nama }}? Akun ini tidak dapat login sampai diaktifkan lagi." @endif>
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="tombol tombol--garis tombol--kecil">{{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                                <form method="POST" action="{{ route('petugas.destroy', $item) }}"
                                    data-konfirmasi="Hapus akun {{ $item->nama }}?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="tombol tombol--bahaya tombol--kecil">Hapus</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="redup kecil">Akun yang sudah mencatat transaksi tidak dapat dihapus; nonaktifkan sebagai gantinya.</p>
@endsection
