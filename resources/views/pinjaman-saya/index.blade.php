{{-- Riwayat peminjaman milik anggota yang sedang login (FR-31, FR-32). --}}
@extends('layouts.app')

@section('judul', 'Pinjaman saya')

@section('isi')
    <h1>Pinjaman saya</h1>

    @if ($peminjaman->isEmpty())
        <p>Belum ada pinjaman.</p>
    @else
        <div class="tabel-gulir">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Koleksi</th>
                        <th scope="col">Tanggal pinjam</th>
                        <th scope="col">Harus kembali</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($peminjaman as $item)
                        <tr>
                            <td>
                                <ul class="daftar-polos">
                                    @foreach ($item->detail as $detail)
                                        <li>
                                            {{ $detail->koleksi->judul }}
                                            @if ($detail->tanggal_kembali)
                                                <span class="redup kecil">(kembali {{ $detail->tanggal_kembali->format('d/m/Y') }})</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </td>
                            <td>{{ $item->tanggal_pinjam->format('d/m/Y') }}</td>
                            <td>{{ $item->tanggal_harus_kembali->format('d/m/Y') }}</td>
                            <td>@include('partials.tanda-jatuh-tempo', ['peminjaman' => $item])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
