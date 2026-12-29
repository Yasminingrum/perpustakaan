{{-- Halaman kelola jenis koleksi: tambah, ubah di baris, dan hapus (FR-21, FR-22, FR-23). --}}
@extends('layouts.app')

@section('judul', 'Jenis koleksi')

@section('isi')
    <h1>Jenis koleksi</h1>

    <form method="POST" action="{{ route('jenis-koleksi.store') }}" class="form-cari" novalidate>
        @csrf
        <div @class(['isian', 'isian--salah' => $errors->has('nama')])>
            <label for="nama" class="sr-only">Nama jenis baru</label>
            <input type="text" id="nama" name="nama" value="{{ old('nama') }}" maxlength="50" placeholder="Nama jenis baru">
            @error('nama') <div class="pesan-galat">{{ $message }}</div> @enderror
        </div>
        <div><button type="submit" class="tombol">Tambah</button></div>
    </form>

    @if ($jenisKoleksi->isEmpty())
        <p>Belum ada jenis koleksi.</p>
    @else
        <div class="tabel-gulir">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Nama</th>
                        <th scope="col">Jumlah koleksi</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($jenisKoleksi as $item)
                        <tr>
                            @if ($idDiubah === $item->id)
                                {{-- Baris yang sedang diubah berisi form --}}
                                <td colspan="3">
                                    <form method="POST" action="{{ route('jenis-koleksi.update', $item) }}" class="form-cari" novalidate>
                                        @csrf
                                        @method('PUT')
                                        <div @class(['isian', 'isian--salah' => $errors->ubahJenis->has('nama')])>
                                            <label for="nama-{{ $item->id }}" class="sr-only">Nama jenis</label>
                                            <input type="text" id="nama-{{ $item->id }}" name="nama" value="{{ old('nama', $item->nama) }}" maxlength="50">
                                            @if ($errors->ubahJenis->has('nama'))
                                                <div class="pesan-galat">{{ $errors->ubahJenis->first('nama') }}</div>
                                            @endif
                                        </div>
                                        <div class="grup-tombol">
                                            <button type="submit" class="tombol tombol--kecil">Simpan</button>
                                            <a href="{{ route('jenis-koleksi.index') }}" class="tombol tombol--garis tombol--kecil">Batal</a>
                                        </div>
                                    </form>
                                </td>
                            @else
                                <td>{{ $item->nama }}</td>
                                <td>{{ $item->koleksi_count }}</td>
                                <td class="aksi">
                                    <a href="{{ route('jenis-koleksi.index', ['ubah' => $item->id]) }}" class="tombol tombol--garis tombol--kecil">Ubah</a>
                                    @if ($item->koleksi_count === 0)
                                        <form method="POST" action="{{ route('jenis-koleksi.destroy', $item) }}"
                                            data-konfirmasi="Hapus jenis {{ $item->nama }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="tombol tombol--bahaya tombol--kecil">Hapus</button>
                                        </form>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="redup kecil">Jenis yang masih dipakai koleksi tidak dapat dihapus.</p>
    @endif
@endsection
