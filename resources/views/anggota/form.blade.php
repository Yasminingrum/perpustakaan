{{-- Isian form anggota beserta akunnya, dipakai halaman tambah dan ubah. --}}
@php($sedangMengubah = $anggota->exists)

<div class="baris-isian">
    <div @class(['isian', 'isian--salah' => $errors->has('nomor_anggota')])>
        <label for="nomor_anggota">Nomor anggota</label>
        <input type="text" id="nomor_anggota" name="nomor_anggota" value="{{ old('nomor_anggota', $anggota->nomor_anggota) }}" maxlength="20">
        @error('nomor_anggota') <div class="pesan-galat">{{ $message }}</div> @enderror
    </div>

    <div @class(['isian', 'isian--salah' => $errors->has('nama')])>
        <label for="nama">Nama</label>
        <input type="text" id="nama" name="nama" value="{{ old('nama', $anggota->nama) }}">
        @error('nama') <div class="pesan-galat">{{ $message }}</div> @enderror
    </div>
</div>

<div @class(['isian', 'isian--salah' => $errors->has('alamat')])>
    <label for="alamat">Alamat <span class="redup">(boleh kosong)</span></label>
    <input type="text" id="alamat" name="alamat" value="{{ old('alamat', $anggota->alamat) }}">
    @error('alamat') <div class="pesan-galat">{{ $message }}</div> @enderror
</div>

<div @class(['isian', 'isian--salah' => $errors->has('telepon')])>
    <label for="telepon">Telepon <span class="redup">(boleh kosong)</span></label>
    <input type="text" id="telepon" name="telepon" value="{{ old('telepon', $anggota->telepon) }}" inputmode="tel">
    @error('telepon') <div class="pesan-galat">{{ $message }}</div> @enderror
</div>

<h2>Akun login</h2>

<div class="baris-isian">
    <div @class(['isian', 'isian--salah' => $errors->has('email')])>
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="{{ old('email', $anggota->user?->email) }}" autocomplete="off">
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
