{{-- Pilihan koleksi beserta stok tersedianya. Koleksi habis tetap tampil dengan tanda habis. --}}
<option value="">— Pilih koleksi —</option>
@foreach ($koleksi as $item)
    @php($tersedia = $item->tersedia())
    <option value="{{ $item->id }}" @selected((string) $terpilih === (string) $item->id)>
        {{ $item->label() }} ({{ $tersedia > 0 ? 'tersedia '.$tersedia : 'habis' }})
    </option>
@endforeach
