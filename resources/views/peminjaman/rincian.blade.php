{{-- Rincian peminjaman dan form pengembalian (FR-13 sampai FR-15, Gambar 4.6). --}}
@extends('layouts.app')

@section('judul', 'Rincian peminjaman')

@php
    $status = $peminjaman->status();
    $adaBelumKembali = $peminjaman->detail->contains(fn ($detail) => ! $detail->sudahKembali());
    $centangLama = array_map('strval', (array) old('koleksi_ids', []));
    $galatKoleksi = collect($errors->get('koleksi_ids'))->merge($errors->get('koleksi_ids.*'))->flatten()->unique();
@endphp

@section('isi')
    <div class="kepala-halaman">
        <h1>Rincian peminjaman</h1>
        <a href="{{ route('peminjaman.index') }}" class="tombol tombol--garis">Kembali ke daftar</a>
    </div>

    <p>
        {{ $peminjaman->anggota->label() }}
        · Dipinjam {{ $peminjaman->tanggal_pinjam->format('d/m/Y') }}
        · Harus kembali {{ $peminjaman->tanggal_harus_kembali->format('d/m/Y') }}
        · <span class="lencana lencana--{{ $status->value }}">{{ $status->label() }}</span>
    </p>
    <p class="redup kecil">Dicatat oleh {{ $peminjaman->petugas->nama }}</p>

    @if ($peminjaman->bisaDiubah())
        <div class="grup-tombol" style="margin-bottom:1rem">
            <a href="{{ route('peminjaman.edit', $peminjaman) }}" class="tombol tombol--garis">Ubah peminjaman</a>
        </div>
    @else
        <p class="redup kecil">Peminjaman ini tidak dapat diubah atau dibatalkan karena sudah ada koleksi yang dikembalikan.</p>
    @endif

    <form method="POST" action="{{ route('pengembalian.store', $peminjaman) }}" novalidate>
        @csrf

        <div class="tabel-gulir">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Pilih</th>
                        <th scope="col">Koleksi</th>
                        <th scope="col">Tanggal kembali</th>
                        <th scope="col">Diterima oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($peminjaman->detail as $detail)
                        <tr>
                            <td>
                                @unless ($detail->sudahKembali())
                                    <input type="checkbox" name="koleksi_ids[]" value="{{ $detail->koleksi_id }}"
                                        id="kembali-{{ $detail->koleksi_id }}"
                                        @checked(in_array((string) $detail->koleksi_id, $centangLama, true))>
                                @endunless
                            </td>
                            <td>
                                <label for="kembali-{{ $detail->koleksi_id }}">{{ $detail->koleksi->label() }}</label>
                            </td>
                            <td>
                                @if ($detail->sudahKembali())
                                    {{ $detail->tanggal_kembali->format('d/m/Y') }}
                                @else
                                    <span class="redup">Belum kembali</span>
                                @endif
                            </td>
                            <td>{{ $detail->petugasPengembalian?->nama }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @foreach ($galatKoleksi as $pesan)
            <div class="pesan-galat">{{ $pesan }}</div>
        @endforeach

        @if ($adaBelumKembali)
            <div @class(['isian', 'isian--salah' => $errors->has('tanggal_kembali')]) style="margin-top:1rem">
                <label for="tanggal_kembali">Tanggal kembali</label>
                <input type="date" id="tanggal_kembali" name="tanggal_kembali"
                    value="{{ old('tanggal_kembali', $hariIni) }}"
                    min="{{ $peminjaman->tanggal_pinjam->toDateString() }}" max="{{ $hariIni }}">
                @error('tanggal_kembali') <div class="pesan-galat">{{ $message }}</div> @enderror
            </div>

            <button type="submit" class="tombol">Simpan pengembalian</button>
        @else
            <p style="margin-top:1rem">Semua koleksi sudah dikembalikan.</p>
        @endif
    </form>

    @if ($peminjaman->bisaDiubah())
        {{-- Pembatalan untuk peminjaman yang salah catat; isinya tetap tersimpan di riwayat --}}
        <details class="kotak-batal" @if ($errors->batal->any()) open @endif>
            <summary>Batalkan peminjaman ini</summary>
            <p class="redup kecil">Gunakan jika peminjaman salah dicatat, misalnya tercatat dua kali. Stok koleksinya kembali tersedia.</p>
            <form method="POST" action="{{ route('peminjaman.destroy', $peminjaman) }}" novalidate
                data-konfirmasi="Batalkan peminjaman ini? Isinya tetap tersimpan di riwayat perubahan.">
                @csrf
                @method('DELETE')
                <div @class(['isian', 'isian--salah' => $errors->batal->has('alasan')])>
                    <label for="alasan-batal">Alasan pembatalan</label>
                    <input type="text" id="alasan-batal" name="alasan" value="{{ old('alasan') }}" maxlength="255">
                    @if ($errors->batal->has('alasan'))
                        <div class="pesan-galat">{{ $errors->batal->first('alasan') }}</div>
                    @endif
                </div>
                <button type="submit" class="tombol tombol--bahaya">Batalkan peminjaman</button>
            </form>
        </details>
    @endif

    @if ($riwayat->isNotEmpty())
        <h2>Riwayat perubahan</h2>
        @include('peminjaman.tabel-riwayat', ['riwayat' => $riwayat, 'tampilkanPeminjaman' => false])
    @endif
@endsection
