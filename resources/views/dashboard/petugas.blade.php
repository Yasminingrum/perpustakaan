{{-- Dashboard petugas dalam bentuk laporan yang dapat dicetak (FR-30). --}}
@extends('layouts.app')

@section('judul', 'Laporan perpustakaan')

@section('isi')
    <div class="kepala-halaman">
        <div>
            <h1>Laporan perpustakaan</h1>
            <p class="redup kecil">
                Per {{ now()->format('d/m/Y H:i') }} ·
                Periode: {{ $pilihanPeriode[$periode] }}@if ($sejak) ({{ \Carbon\CarbonImmutable::parse($sejak)->format('d/m/Y') }} – {{ now()->format('d/m/Y') }})@endif
            </p>
        </div>
        <div class="grup-tombol tidak-dicetak">
            <form method="GET" action="{{ route('dashboard') }}" class="grup-tombol">
                <label for="periode" class="sr-only">Periode</label>
                <select id="periode" name="periode" onchange="this.form.submit()">
                    @foreach ($pilihanPeriode as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($periode === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>
                <noscript><button type="submit" class="tombol tombol--garis">Tampilkan</button></noscript>
            </form>
            <button type="button" class="tombol tombol--garis" onclick="window.print()">Cetak</button>
            <a href="{{ route('peminjaman.create') }}" class="tombol">Catat peminjaman</a>
        </div>
    </div>

    <h2>Keadaan saat ini</h2>
    <ul class="ringkasan">
        <li class="ringkasan__kotak">
            <span class="ringkasan__angka">{{ number_format($jumlah_anggota, 0, ',', '.') }}</span>
            <span class="redup">Anggota</span>
        </li>
        <li class="ringkasan__kotak">
            <span class="ringkasan__angka">{{ number_format($jumlah_koleksi, 0, ',', '.') }}</span>
            <span class="redup">Judul koleksi</span>
        </li>
        <li class="ringkasan__kotak">
            <span class="ringkasan__angka">{{ number_format($total_eksemplar, 0, ',', '.') }}</span>
            <span class="redup">Total eksemplar</span>
        </li>
        <li class="ringkasan__kotak">
            <span class="ringkasan__angka">{{ number_format($eksemplar_dipinjam, 0, ',', '.') }}</span>
            <span class="redup">Eksemplar sedang dipinjam</span>
        </li>
        <li @class(['ringkasan__kotak', 'ringkasan__kotak--galat' => $peminjaman_terlambat > 0])>
            <span class="ringkasan__angka">{{ number_format($peminjaman_terlambat, 0, ',', '.') }}</span>
            <span class="redup">Peminjaman terlambat</span>
        </li>
    </ul>

    <h2>Aktivitas {{ mb_strtolower($pilihanPeriode[$periode]) }}</h2>
    <ul class="ringkasan">
        <li class="ringkasan__kotak">
            <span class="ringkasan__angka">{{ number_format($peminjaman_periode, 0, ',', '.') }}</span>
            <span class="redup">Transaksi peminjaman</span>
        </li>
        <li class="ringkasan__kotak">
            <span class="ringkasan__angka">{{ number_format($eksemplar_periode, 0, ',', '.') }}</span>
            <span class="redup">Eksemplar dipinjam</span>
        </li>
    </ul>

    <h3>Koleksi paling sering dipinjam</h3>
    @if ($terpopuler->isEmpty())
        <p>Belum ada peminjaman pada periode ini.</p>
    @else
        <div class="tabel-gulir">
            <table>
                <thead>
                    <tr>
                        <th scope="col">No.</th>
                        <th scope="col">Kode</th>
                        <th scope="col">Judul</th>
                        <th scope="col">Pengarang</th>
                        <th scope="col">Jenis</th>
                        <th scope="col">Dipinjam</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($terpopuler as $item)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $item->kode }}</td>
                            <td>{{ $item->judul }}</td>
                            <td>{{ $item->pengarang }}</td>
                            <td>{{ $item->jenis->nama }}</td>
                            <td>{{ $item->total_dipinjam }} kali</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="kepala-halaman">
        <h3>Peminjaman terlambat</h3>
        <a href="{{ route('peminjaman.index', ['status' => 'terlambat']) }}" class="tidak-dicetak">Lihat semua yang terlambat</a>
    </div>

    @if ($daftar_terlambat->isEmpty())
        <p>Tidak ada peminjaman yang terlambat.</p>
    @else
        <div class="tabel-gulir">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Anggota</th>
                        <th scope="col">Koleksi belum kembali</th>
                        <th scope="col">Harus kembali</th>
                        <th scope="col">Keterlambatan</th>
                        <th scope="col" class="tidak-dicetak"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($daftar_terlambat as $item)
                        <tr>
                            <td>{{ $item->anggota->label() }}</td>
                            <td>{{ $item->detail->map(fn ($detail) => $detail->koleksi->judul)->implode(', ') }}</td>
                            <td>{{ $item->tanggal_harus_kembali->format('d/m/Y') }}</td>
                            <td><span class="lencana lencana--terlambat">{{ $item->keteranganSisa() }}</span></td>
                            <td class="tidak-dicetak"><a href="{{ route('peminjaman.show', $item) }}">Lihat</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($peminjaman_terlambat > $daftar_terlambat->count())
            <p class="redup kecil">Menampilkan {{ $daftar_terlambat->count() }} dari {{ $peminjaman_terlambat }} peminjaman terlambat, dari yang paling lama.</p>
        @endif
    @endif
@endsection
