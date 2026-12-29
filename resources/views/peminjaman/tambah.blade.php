{{-- Form pencatatan peminjaman (FR-06, FR-07, FR-09, Gambar 4.4).
     Anggota dan koleksi dicari sambil mengetik atau dengan scan barcode, sehingga form tetap ringan
     walaupun anggota dan koleksinya ratusan. --}}
@extends('layouts.app')

@section('judul', 'Catat peminjaman')

@php
    $galatKoleksi = collect($errors->get('koleksi_ids'))->merge($errors->get('koleksi_ids.*'))->flatten()->unique();
@endphp

@section('isi')
    <h1>Catat peminjaman</h1>

    <form method="POST" action="{{ route('peminjaman.store') }}" id="form-peminjaman" novalidate>
        @csrf

        {{-- Anggota: cari, lalu pilih satu --}}
        <div @class(['isian', 'isian--salah' => $errors->has('anggota_id')])>
            <label for="cari-anggota">Anggota</label>
            <input type="hidden" name="anggota_id" id="anggota_id" value="">

            <div class="terpilih" id="anggota-terpilih" hidden>
                <div>
                    <strong data-label></strong>
                    <div class="kecil" data-status></div>
                </div>
                <button type="button" class="tombol tombol--garis tombol--kecil" id="ganti-anggota">Ganti</button>
            </div>

            <div class="pencarian" id="pencarian-anggota">
                <input type="search" id="cari-anggota" placeholder="Ketik nomor atau nama anggota, atau scan kartu"
                    autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="saran-anggota">
                <ul class="saran" id="saran-anggota" role="listbox" aria-label="Hasil pencarian anggota" hidden></ul>
            </div>
            @error('anggota_id') <div class="pesan-galat">{{ $message }}</div> @enderror
        </div>

        {{-- Koleksi: cari atau scan, setiap pilihan masuk ke tabel di bawahnya --}}
        <fieldset @class(['isian', 'isian--salah' => $galatKoleksi->isNotEmpty()]) style="border:0;padding:0;margin:0 0 1rem">
            <legend class="label">Koleksi yang dipinjam</legend>

            <div class="pencarian">
                <label for="cari-koleksi" class="sr-only">Cari koleksi</label>
                <input type="search" id="cari-koleksi" placeholder="Ketik kode, judul, atau pengarang, atau scan barcode"
                    autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="saran-koleksi">
                <ul class="saran" id="saran-koleksi" role="listbox" aria-label="Hasil pencarian koleksi" hidden></ul>
            </div>
            <div class="petunjuk">Tekan Enter untuk menambahkan hasil teratas. Koleksi yang habis tidak dapat dipilih.</div>
            <div class="petunjuk" id="info-koleksi" role="status" aria-live="polite"></div>

            <div class="tabel-gulir">
                <table class="tabel-terpilih" id="tabel-koleksi" hidden>
                    <thead>
                        <tr>
                            <th scope="col">Kode</th>
                            <th scope="col">Judul</th>
                            <th scope="col">Tersedia</th>
                            <th scope="col"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody id="daftar-koleksi"></tbody>
                </table>
            </div>
            <p class="redup" id="koleksi-kosong">Belum ada koleksi yang dipilih.</p>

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

    {{-- Pilihan sebelumnya saat form dikembalikan karena galat --}}
    <script type="application/json" id="data-awal">@json(['anggota' => $anggotaTerpilih, 'koleksi' => $koleksiTerpilih])</script>
@endsection

@push('skrip')
    <script>
        (function () {
            const awal = JSON.parse(document.getElementById('data-awal').textContent); // pilihan sebelumnya

            /**
             * Kotak pencarian dengan daftar saran: mencari ke server sambil mengetik (jeda 250 ms),
             * panah atas/bawah memilih saran, Enter mengambil saran aktif, Escape menutup daftar.
             * Enter juga menunggu hasil terbaru, sehingga scan barcode (mengetik cepat lalu Enter) langsung masuk.
             */
            function pasangPencarian(opsi) {
                const masukan = opsi.masukan;
                const daftar = opsi.daftar;
                let hasil = []; // saran saat ini
                let aktif = -1; // indeks saran yang disorot
                let kataTerakhir = null; // kata yang hasilnya sedang tampil
                let pengendali = null; // untuk membatalkan permintaan lama
                let jeda = null; // penunda pencarian

                function tutup() {
                    daftar.hidden = true;
                    masukan.setAttribute('aria-expanded', 'false');
                    masukan.removeAttribute('aria-activedescendant');
                }

                function baris(teks, kelas) {
                    const li = document.createElement('li');
                    li.className = kelas;
                    li.textContent = teks;
                    return li;
                }

                function gambar() {
                    daftar.replaceChildren();
                    if (hasil.length === 0) {
                        daftar.append(baris('Tidak ditemukan.', 'saran__kosong'));
                    }
                    hasil.forEach(function (item, i) {
                        const li = document.createElement('li');
                        const bisa = opsi.bolehDipilih(item);
                        li.id = daftar.id + '-' + i;
                        li.setAttribute('role', 'option');
                        li.className = 'saran__item' + (bisa ? '' : ' saran__item--mati') + (i === aktif ? ' saran__item--aktif' : '');
                        li.setAttribute('aria-selected', i === aktif ? 'true' : 'false');
                        if (!bisa) {
                            li.setAttribute('aria-disabled', 'true');
                        }
                        opsi.tampilkan(item, li); // isi baris saran
                        li.addEventListener('mousedown', function (event) {
                            event.preventDefault(); // kotak pencarian tetap fokus
                            if (bisa) {
                                ambil(item);
                            }
                        });
                        daftar.append(li);
                    });
                    daftar.hidden = false;
                    masukan.setAttribute('aria-expanded', 'true');
                    if (aktif >= 0) {
                        masukan.setAttribute('aria-activedescendant', daftar.id + '-' + aktif);
                    } else {
                        masukan.removeAttribute('aria-activedescendant');
                    }
                }

                function ambil(item) {
                    opsi.pilih(item);
                    masukan.value = '';
                    hasil = [];
                    kataTerakhir = null;
                    tutup();
                }

                async function cari(kata) {
                    if (pengendali) {
                        pengendali.abort(); // batalkan pencarian sebelumnya
                    }
                    if (kata.trim() === '') {
                        hasil = [];
                        kataTerakhir = kata;
                        tutup();
                        return;
                    }
                    pengendali = new AbortController();
                    try {
                        const respons = await fetch(opsi.url + '?q=' + encodeURIComponent(kata), {
                            headers: { 'Accept': 'application/json' },
                            signal: pengendali.signal,
                        });
                        if (!respons.ok) {
                            throw new Error('gagal');
                        }
                        hasil = await respons.json();
                        kataTerakhir = kata;
                        aktif = hasil.findIndex(opsi.bolehDipilih); // sorot saran pertama yang dapat dipilih
                        gambar();
                    } catch (galat) {
                        if (galat.name === 'AbortError') {
                            return; // diganti pencarian yang lebih baru
                        }
                        hasil = [];
                        daftar.replaceChildren(baris('Pencarian gagal. Periksa koneksi lalu coba lagi.', 'saran__kosong'));
                        daftar.hidden = false;
                    }
                }

                masukan.addEventListener('input', function () {
                    clearTimeout(jeda);
                    jeda = setTimeout(function () { cari(masukan.value); }, 250);
                });

                masukan.addEventListener('keydown', async function (event) {
                    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                        if (hasil.length === 0) {
                            return;
                        }
                        event.preventDefault();
                        const langkah = event.key === 'ArrowDown' ? 1 : -1;
                        aktif = (aktif + langkah + hasil.length) % hasil.length;
                        gambar();
                    } else if (event.key === 'Enter') {
                        event.preventDefault(); // Enter di kotak pencarian tidak mengirim form
                        clearTimeout(jeda);
                        if (kataTerakhir !== masukan.value) {
                            await cari(masukan.value); // hasil belum sesuai ketikan (misalnya hasil scan)
                        }
                        const item = hasil[aktif];
                        if (item && opsi.bolehDipilih(item)) {
                            ambil(item);
                        }
                    } else if (event.key === 'Escape') {
                        tutup();
                    }
                });

                masukan.addEventListener('blur', tutup);
            }

            // ---------- Anggota ----------
            const anggotaId = document.getElementById('anggota_id');
            const panelTerpilih = document.getElementById('anggota-terpilih');
            const panelCari = document.getElementById('pencarian-anggota');
            const cariAnggota = document.getElementById('cari-anggota');

            function keteranganAnggota(item) {
                const bagian = [];
                if (item.berjalan > 0) {
                    bagian.push('sedang meminjam (' + item.berjalan + ' peminjaman)');
                }
                if (item.terlambat > 0) {
                    bagian.push(item.terlambat + ' peminjaman terlambat');
                }
                return bagian.join(' · ');
            }

            function pilihAnggota(item) {
                anggotaId.value = item.id;
                panelTerpilih.querySelector('[data-label]').textContent = item.label;
                const status = panelTerpilih.querySelector('[data-status]');
                status.textContent = keteranganAnggota(item) || 'Tidak ada pinjaman berjalan';
                status.className = 'kecil ' + (item.terlambat > 0 ? 'teks-galat' : 'redup');
                panelTerpilih.hidden = false;
                panelCari.hidden = true;
                document.getElementById('cari-koleksi').focus(); // lanjut ke koleksi
            }

            document.getElementById('ganti-anggota').addEventListener('click', function () {
                anggotaId.value = '';
                panelTerpilih.hidden = true;
                panelCari.hidden = false;
                cariAnggota.focus();
            });

            pasangPencarian({
                masukan: cariAnggota,
                daftar: document.getElementById('saran-anggota'),
                url: @json(route('pencarian.anggota')),
                bolehDipilih: function () { return true; },
                tampilkan: function (item, li) {
                    const nama = document.createElement('span');
                    nama.textContent = item.label;
                    li.append(nama);
                    const keterangan = keteranganAnggota(item);
                    if (keterangan) {
                        const kecil = document.createElement('span');
                        kecil.className = 'kecil ' + (item.terlambat > 0 ? 'teks-galat' : 'redup');
                        kecil.textContent = keterangan;
                        li.append(kecil);
                    }
                },
                pilih: pilihAnggota,
            });

            // ---------- Koleksi ----------
            const tabel = document.getElementById('tabel-koleksi');
            const daftarKoleksi = document.getElementById('daftar-koleksi');
            const kosong = document.getElementById('koleksi-kosong');
            const info = document.getElementById('info-koleksi');
            const terpilih = new Set(); // id koleksi yang sudah ada di tabel

            function perbaruiTabel() {
                tabel.hidden = terpilih.size === 0;
                kosong.hidden = terpilih.size > 0;
            }

            function sel(teks) {
                const td = document.createElement('td');
                td.textContent = teks;
                return td;
            }

            function tambahKoleksi(item) {
                if (terpilih.has(item.id)) {
                    info.textContent = item.kode + ' sudah ada di daftar.';
                    return;
                }
                terpilih.add(item.id);

                const tr = document.createElement('tr');
                tr.append(sel(item.kode));
                const judul = sel(item.judul);
                const pengarang = document.createElement('div');
                pengarang.className = 'redup kecil';
                pengarang.textContent = item.pengarang;
                judul.append(pengarang);
                tr.append(judul);
                tr.append(sel(item.tersedia + ' dari ' + item.stok));

                const aksi = document.createElement('td');
                aksi.className = 'aksi';
                const tersembunyi = document.createElement('input');
                tersembunyi.type = 'hidden';
                tersembunyi.name = 'koleksi_ids[]'; // dikirim ke server
                tersembunyi.value = item.id;
                const hapus = document.createElement('button');
                hapus.type = 'button';
                hapus.className = 'tombol tombol--garis tombol--kecil';
                hapus.textContent = 'Hapus';
                hapus.setAttribute('aria-label', 'Hapus ' + item.kode + ' dari daftar');
                hapus.addEventListener('click', function () {
                    terpilih.delete(item.id);
                    tr.remove();
                    info.textContent = item.kode + ' dihapus dari daftar.';
                    perbaruiTabel();
                });
                aksi.append(tersembunyi, hapus);
                tr.append(aksi);

                daftarKoleksi.append(tr);
                info.textContent = item.kode + ' ditambahkan. Jumlah koleksi: ' + terpilih.size + '.';
                perbaruiTabel();
            }

            pasangPencarian({
                masukan: document.getElementById('cari-koleksi'),
                daftar: document.getElementById('saran-koleksi'),
                url: @json(route('pencarian.koleksi')),
                bolehDipilih: function (item) { return item.tersedia > 0 && !terpilih.has(item.id); },
                tampilkan: function (item, li) {
                    const teks = document.createElement('span');
                    const kode = document.createElement('strong');
                    kode.textContent = item.kode;
                    teks.append(kode, ' ' + item.judul + ' — ' + item.pengarang);
                    const status = document.createElement('span');
                    if (terpilih.has(item.id)) {
                        status.className = 'kecil redup';
                        status.textContent = 'sudah dipilih';
                    } else if (item.tersedia > 0) {
                        status.className = 'kecil redup';
                        status.textContent = 'tersedia ' + item.tersedia;
                    } else {
                        status.className = 'lencana lencana--habis';
                        status.textContent = 'Habis';
                    }
                    li.append(teks, status);
                },
                pilih: tambahKoleksi,
            });

            // Isi ulang pilihan sebelumnya
            if (awal.anggota) {
                pilihAnggota(awal.anggota);
            }
            awal.koleksi.forEach(tambahKoleksi);
            info.textContent = '';
            perbaruiTabel();

            // ---------- Tanggal harus kembali: tanggal pinjam + lama pinjam. Server tetap menghitung ulang. ----------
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
