{{-- Isian form akun petugas, dipakai halaman tambah dan ubah. --}}
@php($sedangMengubah = $petugas->exists)

<div @class(['isian', 'isian--salah' => $errors->has('nama')])>
    <label for="nama">Nama</label>
    <input type="text" id="nama" name="nama" value="{{ old('nama', $petugas->nama) }}" maxlength="100">
    @error('nama') <div class="pesan-galat">{{ $message }}</div> @enderror
</div>

<div class="baris-isian">
    <div @class(['isian', 'isian--salah' => $errors->has('email')])>
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="{{ old('email', $petugas->email) }}" autocomplete="off">
        @error('email') <div class="pesan-galat">{{ $message }}</div> @enderror
    </div>

    <div @class(['isian', 'isian--salah' => $errors->has('password')])>
        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="new-password">
        <div class="petunjuk">
            {{ $sedangMengubah ? 'Kosongkan jika password tidak diganti.' : 'Paling sedikit 8 karakter.' }}
        </div>
        @error('password') <div class="pesan-galat">{{ $message }}</div> @enderror
    </div>
</div>
