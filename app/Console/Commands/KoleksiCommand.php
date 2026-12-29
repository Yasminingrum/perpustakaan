<?php

namespace App\Console\Commands;

use App\Http\Requests\SimpanKoleksiRequest;
use App\Services\JenisKoleksiService;
use App\Services\KoleksiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Perintah terminal untuk memasukkan koleksi dari keyboard (langkah 7 dan 9).
 *
 * Koleksi yang baru dimasukkan ditampung di array dua dimensi, diurutkan menurut judul,
 * lalu ditampilkan di layar beserta jumlahnya.
 */
class KoleksiCommand extends Command
{
    /**
     * Nama dan tanda tangan perintah.
     *
     * @var string
     */
    protected $signature = 'perpustakaan:koleksi';

    /**
     * Keterangan perintah di daftar php artisan list.
     *
     * @var string
     */
    protected $description = 'Memasukkan data koleksi dari keyboard, satu atau beberapa sekaligus';

    /**
     * Menjalankan perintah.
     *
     * @param  KoleksiService  $koleksiService  Aturan bisnis koleksi, disuntikkan oleh Laravel.
     * @param  JenisKoleksiService  $jenisKoleksiService  Pilihan jenis koleksi.
     * @return int Kode keluar: 0 berarti berhasil.
     */
    public function handle(KoleksiService $koleksiService, JenisKoleksiService $jenisKoleksiService): int
    {
        $pilihanJenis = $jenisKoleksiService->daftar()->pluck('id', 'nama')->all(); // nama => id, urut nama

        if ($pilihanJenis === []) { // koleksi wajib berjenis
            $this->error('Belum ada jenis koleksi. Tambahkan jenis koleksi terlebih dahulu.');

            return self::FAILURE;
        }

        /**
         * Array dua dimensi: dimensi pertama berindeks angka (satu baris per koleksi),
         * dimensi kedua berindeks nama kolom. Panjangnya bertambah setiap kali koleksi disimpan.
         *
         * @var list<array{kode: string, judul: string, pengarang: string, jenis: string, stok: int}> $koleksiBaru
         */
        $koleksiBaru = [];

        $this->info('Masukkan data koleksi. Isian yang boleh kosong cukup ditekan Enter.'); // petunjuk awal

        do { // pengulangan: minimal satu koleksi
            $data = [
                'kode' => $this->tanyaKode($koleksiService), // kode diminta ulang jika sudah dipakai
                'judul' => $this->tanya('Judul', 'judul'),
                'pengarang' => $this->tanya('Pengarang', 'pengarang'),
                'penerbit' => $this->tanya('Penerbit (boleh kosong)', 'penerbit'),
                'tahun' => $this->tanya('Tahun terbit (boleh kosong)', 'tahun'),
                'jenis_koleksi_id' => $pilihanJenis[$this->choice('Jenis', array_keys($pilihanJenis), 0)], // nama dipilih, id disimpan
                'stok' => $this->tanya('Stok', 'stok', '1'), // bawaan 1 eksemplar
            ];

            $koleksi = $koleksiService->simpan($data); // simpan ke basis data lewat service

            $koleksiBaru[] = [ // tambahkan ke akhir array
                'kode' => $koleksi->kode,
                'judul' => $koleksi->judul,
                'pengarang' => $koleksi->pengarang,
                'jenis' => $koleksi->jenis->nama,
                'stok' => $koleksi->stok,
            ];

            $this->info("Koleksi {$koleksi->kode} tersimpan."); // keluaran ke layar
        } while ($this->confirm('Tambah koleksi lain?', false)); // ulangi jika dijawab ya

        usort($koleksiBaru, fn (array $a, array $b): int => strcasecmp($a['judul'], $b['judul'])); // urutkan menurut judul

        $this->newLine();
        $this->info('Koleksi yang baru dimasukkan:');
        $this->table(['Kode', 'Judul', 'Pengarang', 'Jenis', 'Stok'], $koleksiBaru); // tampilkan tabel
        $this->line('Jumlah: '.count($koleksiBaru).' koleksi'); // panjang array

        return self::SUCCESS;
    }

    /**
     * Meminta kode koleksi sampai kodenya benar dan belum dipakai.
     *
     * @param  KoleksiService  $koleksiService  Untuk memeriksa kode yang sudah ada.
     * @return string Kode koleksi yang dapat dipakai.
     */
    private function tanyaKode(KoleksiService $koleksiService): string
    {
        while (true) { // ulangi sampai kode dapat dipakai
            $kode = (string) $this->tanya('Kode', 'kode'); // kode wajib, paling banyak 20 karakter

            if ($koleksiService->cariKode($kode) === null) { // kode belum dipakai
                return $kode;
            }

            $this->error('Kode koleksi sudah digunakan.'); // percabangan: kode sudah ada, minta lagi
        }
    }

    /**
     * Meminta satu isian dari keyboard dan memeriksanya dengan aturan form koleksi.
     *
     * @param  string  $pertanyaan  Teks pertanyaan.
     * @param  string  $kolom  Nama kolom untuk memilih aturan validasi.
     * @param  string|null  $bawaan  Jawaban bawaan jika hanya Enter yang ditekan.
     * @return string|null Jawaban yang sudah benar; null untuk isian kosong yang boleh kosong.
     */
    private function tanya(string $pertanyaan, string $kolom, ?string $bawaan = null): ?string
    {
        while (true) { // ulangi sampai isian benar
            $jawaban = trim((string) $this->ask($pertanyaan, $bawaan)); // baca dari keyboard
            $nilai = $jawaban === '' ? null : $jawaban; // kosong menjadi null

            $validator = Validator::make(
                [$kolom => $nilai],
                [$kolom => SimpanKoleksiRequest::aturanDasar()[$kolom]], // aturan sama dengan form
                SimpanKoleksiRequest::pesan(),
            );

            if ($validator->passes()) { // isian benar
                return $nilai;
            }

            $this->error($validator->errors()->first($kolom)); // tampilkan pesan, lalu tanya lagi
        }
    }
}
