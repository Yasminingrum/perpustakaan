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
@endsection
