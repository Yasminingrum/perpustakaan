{{-- Halaman galat 403 berbahasa Indonesia. --}}
@include('errors.dasar', ['kode' => 403, 'judul' => 'Akses ditolak', 'pesan' => $exception->getMessage() ?: 'Anda tidak memiliki hak akses ke halaman ini.'])
