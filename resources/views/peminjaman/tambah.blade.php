{{-- Form pencatatan peminjaman (FR-06, FR-07, FR-09, Gambar 4.4). --}}
@extends('layouts.app')

@section('judul', 'Catat peminjaman')

@php
    // Baris pilihan koleksi: dari isian sebelumnya jika form dikembalikan, atau satu baris kosong.
    $pilihanLama = old('koleksi_ids', ['']);
    $pilihanLama = is_array($pilihanLama) && $pilihanLama !== [] ? array_values($pilihanLama) : [''];
    $galatKoleksi = collect($errors->get('koleksi_ids'))->merge($errors->get('koleksi_ids.*'))->flatten()->unique();
@endphp

@section('isi')
    <h1>Catat peminjaman</h1>

    <form method="POST" action="{{ route('peminjaman.store') }}" novalidate>
        @csrf

        <div @class(['isian', 'isian--salah' => $errors->has('anggota_id')])>
            <label for="anggota_id">Anggota</label>
            <select id="anggota_id" name="anggota_id">
                <option value="">— Pilih anggota —</option>
                @foreach ($anggota as $item)
                    <option value="{{ $item->id }}" @selected((string) old('anggota_id') === (string) $item->id)>{{ $item->label() }}</option>
                @endforeach
            </select>
            @error('anggota_id') <div class="pesan-galat">{{ $message }}</div> @enderror
        </div>

        <fieldset @class(['isian', 'isian--salah' => $galatKoleksi->isNotEmpty()]) style="border:0;padding:0;margin:0 0 1rem">
            <legend class="label">Koleksi yang dipinjam</legend>

            <div id="daftar-koleksi">
                @foreach ($pilihanLama as $indeks => $terpilih)
                    <div class="baris-koleksi">
                        <label for="koleksi-{{ $indeks }}" class="sr-only">Koleksi {{ $indeks + 1 }}</label>
                        <select id="koleksi-{{ $indeks }}" name="koleksi_ids[]">
                            @include('peminjaman.pilihan-koleksi', ['koleksi' => $koleksi, 'terpilih' => $terpilih])
                        </select>
                        <button type="button" class="tombol tombol--garis tombol--kecil" data-hapus-baris>Hapus</button>
                    </div>
                @endforeach
            </div>

            <template id="templat-koleksi">
                <div class="baris-koleksi">
                    <label class="sr-only">Koleksi</label>
                    <select name="koleksi_ids[]">
                        @include('peminjaman.pilihan-koleksi', ['koleksi' => $koleksi, 'terpilih' => ''])
                    </select>
                    <button type="button" class="tombol tombol--garis tombol--kecil" data-hapus-baris>Hapus</button>
                </div>
            </template>

            <button type="button" id="tambah-koleksi" class="tombol tombol--garis">+ Tambah koleksi</button>

            @foreach ($galatKoleksi as $pesan)
                <div class="pesan-galat">{{ $pesan }}</div>
            @endforeach
        </fieldset>

        <div class="baris-isian">
            <div @class(['isian', 'isian--salah' => $errors->has('tanggal_pinjam')])>
                <label for="tanggal_pinjam">Tanggal pinjam</label>
                <input type="date" id="tanggal_pinjam" name="tanggal_pinjam" value="{{ old('tanggal_pinjam', $hariIni) }}" max="{{ $hariIni }}">
                @error('tanggal_pinjam') <div class="pesan-galat">{{ $message }}</div> @enderror
            </div>

            <div class="isian">
                <label for="tanggal_harus_kembali">Tanggal harus kembali</label>
                <input type="text" id="tanggal_harus_kembali" value="{{ $harusKembali->format('d/m/Y') }}" readonly aria-describedby="petunjuk-kembali">
                <div class="petunjuk" id="petunjuk-kembali">Terisi otomatis, {{ $lamaPinjam }} hari setelah tanggal pinjam</div>
            </div>
        </div>

        <div class="grup-tombol">
            <button type="submit" class="tombol">Simpan</button>
            <a href="{{ route('peminjaman.index') }}" class="tombol tombol--garis">Batal</a>
        </div>
    </form>
@endsection

@push('skrip')
    <script>
        (function () {
            const daftar = document.getElementById('daftar-koleksi'); // wadah baris koleksi
            const templat = document.getElementById('templat-koleksi'); // contoh baris baru
            let nomor = daftar.children.length; // penomoran id baris baru

            // Tambah satu baris pilihan koleksi.
            document.getElementById('tambah-koleksi').addEventListener('click', function () {
                const baris = templat.content.firstElementChild.cloneNode(true); // salin templat
                const pilihan = baris.querySelector('select');
                pilihan.id = 'koleksi-' + nomor; // id unik agar label terhubung
                baris.querySelector('label').htmlFor = pilihan.id;
                nomor++;
                daftar.appendChild(baris); // tampilkan baris baru
                pilihan.focus();
            });

            // Hapus baris pilihan koleksi; baris terakhir hanya dikosongkan.
            daftar.addEventListener('click', function (event) {
                if (!event.target.matches('[data-hapus-baris]')) {
                    return;
                }
                const baris = event.target.closest('.baris-koleksi');
                if (daftar.children.length > 1) {
                    baris.remove();
                } else {
                    baris.querySelector('select').value = '';
                }
            });

            // Hitung tampilan tanggal harus kembali: tanggal pinjam + lama pinjam. Server tetap menghitung ulang.
            const lama = {{ $lamaPinjam }};
            const masukan = document.getElementById('tanggal_pinjam');
            const keluaran = document.getElementById('tanggal_harus_kembali');

            function perbarui() {
                const bagian = masukan.value.split('-'); // format Y-m-d
                if (bagian.length !== 3) {
                    keluaran.value = '';
                    return;
                }
                const tanggal = new Date(Number(bagian[0]), Number(bagian[1]) - 1, Number(bagian[2]) + lama);
                const dua = (n) => String(n).padStart(2, '0');
                keluaran.value = dua(tanggal.getDate()) + '/' + dua(tanggal.getMonth() + 1) + '/' + tanggal.getFullYear();
            }

            masukan.addEventListener('change', perbarui);
            masukan.addEventListener('input', perbarui);
            perbarui();
        })();
    </script>
@endpush
