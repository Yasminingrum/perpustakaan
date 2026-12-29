{{-- Jumlah tersedia dari stok, atau tanda "Habis" jika tidak ada yang dapat dipinjam. --}}
@php($tersedia = $item->tersedia())
@if ($tersedia > 0)
    {{ $tersedia }} dari {{ $item->stok }}
@else
    <span class="lencana lencana--habis">Habis</span>
@endif
