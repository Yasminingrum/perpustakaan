{{-- Form ubah peminjaman yang belum memiliki pengembalian. Perubahan dicatat di riwayat beserta alasannya. --}}
@extends('layouts.app')

@section('judul', 'Ubah peminjaman')

@section('isi')
    <h1>Ubah peminjaman</h1>
    <p class="redup kecil">
        Dicatat {{ $peminjaman->created_at?->format('d/m/Y H:i') }} oleh {{ $peminjaman->petugas->nama }}.
        Perubahan hanya dapat dilakukan selama belum ada koleksi yang dikembalikan, dan akan tercatat di riwayat.
    </p>

    <form method="POST" action="{{ route('peminjaman.update', $peminjaman) }}" id="form-peminjaman" novalidate>
        @csrf
        @method('PUT')
        @include('peminjaman.form')

        <div @class(['isian', 'isian--salah' => $errors->has('alasan')])>
            <label for="alasan">Alasan perubahan</label>
            <input type="text" id="alasan" name="alasan" value="{{ old('alasan') }}" maxlength="255"
                placeholder="Misalnya: salah input tanggal pinjam">
            @error('alasan') <div class="pesan-galat">{{ $message }}</div> @enderror
        </div>

        <div class="grup-tombol">
            <button type="submit" class="tombol">Simpan perubahan</button>
            <a href="{{ route('peminjaman.show', $peminjaman) }}" class="tombol tombol--garis">Batal</a>
        </div>
    </form>
@endsection
