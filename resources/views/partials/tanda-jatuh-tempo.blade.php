{{-- Tanda status peminjaman untuk anggota: Terlambat, Segera jatuh tempo, Dipinjam, atau Sudah kembali (FR-32). --}}
@php($status = $peminjaman->status())
@if ($status === \App\Enums\StatusPeminjaman::TERLAMBAT)
    <span class="lencana lencana--terlambat">Terlambat</span>
    <span class="redup kecil">{{ $peminjaman->keteranganSisa() }}</span>
@elseif ($peminjaman->segeraJatuhTempo())
    <span class="lencana lencana--segera">Segera jatuh tempo</span>
    <span class="redup kecil">{{ $peminjaman->keteranganSisa() }}</span>
@elseif ($status === \App\Enums\StatusPeminjaman::SELESAI)
    <span class="lencana lencana--selesai">Sudah kembali</span>
@else
    <span class="lencana lencana--dipinjam">Dipinjam</span>
    <span class="redup kecil">{{ $peminjaman->keteranganSisa() }}</span>
@endif
