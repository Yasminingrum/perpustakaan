<?php

namespace App\Services;

use App\Http\Requests\SimpanKoleksiRequest;
use App\Models\Koleksi;
use App\Repositories\Interfaces\KoleksiRepositoryInterface;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use UnexpectedValueException;

/**
 * Menulis data koleksi ke berkas CSV dan membacanya kembali (langkah 10, FR-23 sampai FR-25).
 */
class KoleksiCsvService
{
    /** Urutan judul kolom berkas CSV. */
    public const KOLOM = ['kode', 'judul', 'pengarang', 'penerbit', 'tahun', 'jenis', 'stok'];

    /**
     * Menerima repository melalui dependency injection.
     *
     * @param  KoleksiRepositoryInterface  $repositori  Akses data koleksi.
     */
    public function __construct(private KoleksiRepositoryInterface $repositori) {}

    /**
     * Menulis seluruh koleksi ke berkas CSV yang sudah dibuka.
     *
     * @param  resource  $berkas  Handle berkas yang terbuka untuk ditulis, misalnya php://output.
     * @return int Jumlah baris data yang ditulis (tanpa judul kolom).
     */
    public function ekspor($berkas): int
    {
        fputcsv($berkas, self::KOLOM, ',', '"', ''); // baris pertama: judul kolom

        $jumlah = 0; // penghitung baris data

        foreach ($this->repositori->semua() as $koleksi) { // pengulangan setiap koleksi
            /** @var Koleksi $koleksi */
            fputcsv($berkas, [
                $koleksi->kode,
                $koleksi->judul,
                $koleksi->pengarang,
                $koleksi->penerbit,
                $koleksi->tahun,
                $koleksi->jenis->value, // simpan nilai enum, misalnya "buku"
                $koleksi->stok,
            ], ',', '"', '');
            $jumlah++; // tambah penghitung
        }

        return $jumlah;
    }

    /**
     * Membaca berkas CSV dan menyimpan setiap baris yang benar.
     *
     * @param  string  $lokasiBerkas  Lokasi berkas CSV di disk.
     * @return HasilImpor Jumlah baris berhasil dan daftar baris yang gagal.
     *
     * @throws UnexpectedValueException Jika judul kolom tidak sesuai format.
     * @throws RuntimeException Jika berkas tidak dapat dibuka.
     */
    public function impor(string $lokasiBerkas): HasilImpor
    {
        $berkas = @fopen($lokasiBerkas, 'r'); // buka berkas untuk dibaca

        if ($berkas === false) { // berkas tidak dapat dibuka
            throw new RuntimeException('Berkas tidak dapat dibuka.');
        }

        try {
            $barisPertama = (string) fgets($berkas); // baca baris judul kolom sebagai teks
            $pemisah = substr_count($barisPertama, ';') > substr_count($barisPertama, ',') ? ';' : ','; // Excel Indonesia memakai ;
            $judulKolom = str_getcsv($this->buangBom($barisPertama), $pemisah, '"', ''); // pecah menjadi array
            $judulKolom = array_map(fn ($kolom): string => strtolower(trim((string) $kolom)), $judulKolom); // rapikan

            if ($judulKolom !== self::KOLOM) { // judul kolom harus sama persis urutannya
                throw new UnexpectedValueException('Judul kolom salah. Format yang benar: '.implode(',', self::KOLOM).'.');
            }

            $berhasil = 0; // jumlah baris yang tersimpan
            $gagal = []; // daftar baris yang gagal
            $nomorBaris = 1; // baris 1 adalah judul kolom

            while (($baris = fgetcsv($berkas, null, $pemisah, '"', '')) !== false) { // pengulangan setiap baris
                $nomorBaris++; // nomor baris di berkas

                if ($baris === [null] || implode('', array_map('trim', array_map('strval', $baris))) === '') {
                    continue; // lewati baris kosong
                }

                $data = $this->petakanBaris($baris); // ubah array berindeks menjadi array bernama kolom
                $alasan = $this->periksaBaris($data); // daftar kesalahan baris ini

                if ($alasan === [] && $this->repositori->cariKode((string) $data['kode']) !== null) { // kode sudah ada
                    $alasan[] = 'Kode koleksi sudah digunakan.';
                }

                if ($alasan !== []) { // baris salah: catat nomor dan alasannya
                    $gagal[] = ['baris' => $nomorBaris, 'alasan' => implode(' ', $alasan)];

                    continue;
                }

                $this->repositori->simpan($data); // baris benar: INSERT koleksi
                $berhasil++; // tambah penghitung
            }

            return new HasilImpor($berhasil, $gagal); // Creator: service membuat HasilImpor
        } finally {
            fclose($berkas); // berkas selalu ditutup, juga saat terjadi galat
        }
    }

    /**
     * Memeriksa satu baris dengan aturan yang sama seperti form koleksi.
     *
     * @param  array<string, string|null>  $data  Data satu baris.
     * @return list<string> Pesan kesalahan; kosong jika baris benar.
     */
    private function periksaBaris(array $data): array
    {
        $validator = Validator::make($data, SimpanKoleksiRequest::aturanDasar(), SimpanKoleksiRequest::pesan()); // aturan bersama

        return array_values($validator->errors()->all()); // semua pesan kesalahan
    }

    /**
     * Memetakan nilai baris CSV ke nama kolom. Teks kosong diubah menjadi null.
     *
     * @param  array<int, string|null>  $baris  Nilai baris sesuai urutan kolom.
     * @return array<string, string|null> Data bernama kolom.
     */
    private function petakanBaris(array $baris): array
    {
        $data = []; // hasil pemetaan

        foreach (self::KOLOM as $indeks => $kolom) { // pengulangan setiap kolom
            $nilai = isset($baris[$indeks]) ? trim((string) $baris[$indeks]) : ''; // nilai kolom, dirapikan
            $data[$kolom] = $nilai === '' ? null : $nilai; // kosong menjadi null
        }

        if ($data['jenis'] !== null) { // jenis tidak membedakan huruf besar dan kecil
            $data['jenis'] = strtolower($data['jenis']);
        }

        return $data;
    }

    /**
     * Membuang tanda BOM UTF-8 di awal berkas yang biasa ditambahkan Excel.
     *
     * @param  string  $teks  Baris pertama berkas.
     * @return string Baris tanpa BOM.
     */
    private function buangBom(string $teks): string
    {
        return str_starts_with($teks, "\xEF\xBB\xBF") ? substr($teks, 3) : $teks; // BOM adalah 3 byte pertama
    }
}
