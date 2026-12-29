{{-- Form ubah akun petugas (FR-27). --}}
@extends('layouts.app')

@section('judul', 'Ubah petugas')

@section('isi')
    <h1>Ubah petugas</h1>

    <form method="POST" action="{{ route('petugas.update', $petugas) }}" novalidate>
        @csrf
        @method('PUT')
        @include('petugas.form')

        <div class="grup-tombol">
            <button type="submit" class="tombol">Simpan</button>
            <a href="{{ route('petugas.index') }}" class="tombol tombol--garis">Batal</a>
        </div>
    </form>
@endsection
