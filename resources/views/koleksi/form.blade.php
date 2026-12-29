{{-- Isian form koleksi, dipakai halaman tambah dan ubah. --}}
<div class="baris-isian">
    <div @class(['isian', 'isian--salah' => $errors->has('kode')])>
        <label for="kode">Kode</label>
        <input type="text" id="kode" name="kode" value="{{ old('kode', $koleksi->kode) }}" maxlength="20">
        @error('kode') <div class="pesan-galat">{{ $message }}</div> @enderror
    </div>

    <div @class(['isian', 'isian--salah' => $errors->has('jenis_koleksi_id')])>
        <label for="jenis_koleksi_id">Jenis</label>
        <select id="jenis_koleksi_id" name="jenis_koleksi_id">
            <option value="">— Pilih jenis —</option>
            @foreach ($jenisKoleksi as $pilihan)
                <option value="{{ $pilihan->id }}" @selected((string) old('jenis_koleksi_id', $koleksi->jenis_koleksi_id) === (string) $pilihan->id)>{{ $pilihan->nama }}</option>
            @endforeach
        </select>
        @error('jenis_koleksi_id') <div class="pesan-galat">{{ $message }}</div> @enderror
        @if ($jenisKoleksi->isEmpty())
            <div class="petunjuk">Belum ada jenis koleksi. Tambahkan di menu <a href="{{ route('jenis-koleksi.index') }}">Jenis</a>.</div>
        @endif
    </div>
</div>

<div @class(['isian', 'isian--salah' => $errors->has('judul')])>
    <label for="judul">Judul</label>
    <input type="text" id="judul" name="judul" value="{{ old('judul', $koleksi->judul) }}">
    @error('judul') <div class="pesan-galat">{{ $message }}</div> @enderror
</div>

<div class="baris-isian">
    <div @class(['isian', 'isian--salah' => $errors->has('pengarang')])>
        <label for="pengarang">Pengarang</label>
        <input type="text" id="pengarang" name="pengarang" value="{{ old('pengarang', $koleksi->pengarang) }}">
        @error('pengarang') <div class="pesan-galat">{{ $message }}</div> @enderror
    </div>

    <div @class(['isian', 'isian--salah' => $errors->has('penerbit')])>
        <label for="penerbit">Penerbit <span class="redup">(boleh kosong)</span></label>
        <input type="text" id="penerbit" name="penerbit" value="{{ old('penerbit', $koleksi->penerbit) }}">
        @error('penerbit') <div class="pesan-galat">{{ $message }}</div> @enderror
    </div>
</div>

<div class="baris-isian">
    <div @class(['isian', 'isian--salah' => $errors->has('tahun')])>
        <label for="tahun">Tahun terbit <span class="redup">(boleh kosong)</span></label>
        <input type="number" id="tahun" name="tahun" value="{{ old('tahun', $koleksi->tahun) }}" max="{{ now()->year }}">
        @error('tahun') <div class="pesan-galat">{{ $message }}</div> @enderror
    </div>

    <div @class(['isian', 'isian--salah' => $errors->has('stok')])>
        <label for="stok">Stok</label>
        <input type="number" id="stok" name="stok" value="{{ old('stok', $koleksi->stok) }}" step="1">
        <div class="petunjuk">Jumlah eksemplar yang dimiliki.</div>
        @error('stok') <div class="pesan-galat">{{ $message }}</div> @enderror
    </div>
</div>
