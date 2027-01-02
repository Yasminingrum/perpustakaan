{{-- Tabel riwayat perubahan dan pembatalan peminjaman. --}}
<div class="tabel-gulir">
    <table>
        <thead>
            <tr>
                <th scope="col">Waktu</th>
                @if ($tampilkanPeminjaman)
                    <th scope="col">Peminjaman</th>
                @endif
                <th scope="col">Aksi</th>
                <th scope="col">Perubahan</th>
                <th scope="col">Alasan</th>
                <th scope="col">Petugas</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($riwayat as $item)
                <tr>
                    <td>{{ $item->created_at->format('d/m/Y H:i') }}</td>
                    @if ($tampilkanPeminjaman)
                        <td>
                            {{-- Peminjaman yang sudah dibatalkan tidak punya halaman rincian --}}
                            @if ($item->peminjaman === null)
                                No. {{ $item->peminjaman_id }}
                            @else
                                <a href="{{ route('peminjaman.show', $item->peminjaman) }}">No. {{ $item->peminjaman_id }}</a>
                            @endif
                            <div class="redup kecil">{{ $item->sebelum['anggota'] }}</div>
                        </td>
                    @endif
                    <td>
                        <span @class(['lencana', 'lencana--dipinjam' => $item->aksi === \App\Enums\AksiRiwayat::UBAH, 'lencana--habis' => $item->aksi === \App\Enums\AksiRiwayat::BATAL])>
                            {{ $item->aksi->label() }}
                        </span>
                    </td>
                    <td>
                        @if ($item->aksi === \App\Enums\AksiRiwayat::BATAL)
                            Tanggal pinjam {{ $item->sebelum['tanggal_pinjam'] }}:
                            {{ implode(', ', $item->sebelum['koleksi']) }}
                        @else
                            <ul class="daftar-polos">
                                @foreach ($item->perubahan() as $bagian => [$lama, $baru])
                                    <li><strong>{{ $bagian }}:</strong> {{ $lama }} → {{ $baru }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </td>
                    <td>{{ $item->alasan }}</td>
                    <td>{{ $item->petugas->nama }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
