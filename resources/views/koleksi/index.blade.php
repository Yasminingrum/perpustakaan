{{-- Halaman kelola koleksi, ekspor dan impor CSV (FR-16 sampai FR-19, FR-23 sampai FR-25, Gambar 4.7). --}}
@extends('layouts.app')

@section('judul', 'Kelola koleksi')

@section('isi')
    <div class="kepala-halaman">
        <h1>Kelola koleksi</h1>
        <div class="grup-tombol">
            <a href="{{ route('koleksi.ekspor') }}" class="tombol tombol--garis">Ekspor CSV</a>
            <a href="{{ route('koleksi.create') }}" class="tombol">Tambah koleksi</a>
        </div>
    </div>

    <form method="POST" action="{{ route('koleksi.impor') }}" enctype="multipart/form-data" class="form-impor" style="margin-bottom:.4rem">
        @csrf
        <label for="berkas" class="label" style="margin:0">Impor CSV</label>
        <input type="file" id="berkas" name="berkas" accept=".csv,text/csv">
        <button type="submit" class="tombol tombol--garis">Impor CSV</button>
    </form>
    <p class="petunjuk" style="margin-top:0">
        Judul kolom: {{ implode(',', \App\Services\KoleksiCsvService::KOLOM) }}. Jenis harus sama dengan nama di menu Jenis, misalnya Buku. Paling besar 2 MB.
    </p>
    @error('berkas') <div class="kotak-pesan kotak-pesan--galat" role="alert">{{ $message }}</div> @enderror

    @if ($hasil = session('hasil_impor'))
        <div @class(['kotak-pesan', 'kotak-pesan--sukses' => $hasil['gagal'] === [], 'kotak-pesan--galat' => $hasil['gagal'] !== []]) role="status">
            {{ $hasil['berhasil'] }} baris berhasil diimpor.
            @if ($hasil['gagal'] !== [])
                {{ count($hasil['gagal']) }} baris gagal:
                <ul>
                    @foreach ($hasil['gagal'] as $gagal)
                        <li>Baris {{ $gagal['baris'] }}: {{ $gagal['alasan'] }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    <form method="GET" action="{{ route('koleksi.index') }}" class="form-cari" role="search">
        <label for="cari" class="sr-only">Cari judul atau pengarang</label>
        <input type="search" id="cari" name="cari" value="{{ $cari }}" placeholder="Cari judul atau pengarang">
        <button type="submit" class="tombol">Cari</button>
        @if ($cari !== '')
            <a href="{{ route('koleksi.index') }}" class="tombol tombol--garis">Tampilkan semua</a>
        @endif
    </form>

    @if ($koleksi->total() === 0)
        <p>{{ $cari !== '' ? 'Koleksi tidak ditemukan.' : 'Belum ada koleksi.' }}</p>
    @else
        <p class="redup kecil">Menampilkan {{ $koleksi->firstItem() }}–{{ $koleksi->lastItem() }} dari {{ $koleksi->total() }} koleksi</p>

        <div class="tabel-gulir">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Kode</th>
                        <th scope="col">Judul</th>
                        <th scope="col">Pengarang</th>
                        <th scope="col">Jenis</th>
                        <th scope="col">Stok</th>
                        <th scope="col">Tersedia</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($koleksi as $item)
                        <tr>
                            <td>{{ $item->kode }}</td>
                            <td>{{ $item->judul }}</td>
                            <td>{{ $item->pengarang }}</td>
                            <td>{{ $item->jenis->label() }}</td>
                            <td>{{ $item->stok }}</td>
                            <td>{{ $item->tersedia() }}</td>
                            <td class="aksi">
                                <a href="{{ route('koleksi.edit', $item) }}" class="tombol tombol--garis tombol--kecil">Ubah</a>
                                <form method="POST" action="{{ route('koleksi.destroy', $item) }}"
                                    data-konfirmasi="Hapus koleksi {{ $item->label() }}?">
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

        {{ $koleksi->links('partials.paginasi') }}
    @endif
@endsection
