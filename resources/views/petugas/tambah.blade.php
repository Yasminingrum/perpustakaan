{{-- Form tambah akun petugas (FR-27). --}}
@extends('layouts.app')

@section('judul', 'Tambah petugas')

@section('isi')
    <h1>Tambah petugas</h1>

    <form method="POST" action="{{ route('petugas.store') }}" novalidate>
        @csrf
        @include('petugas.form')

        <div class="grup-tombol">
            <button type="submit" class="tombol">Simpan</button>
            <a href="{{ route('petugas.index') }}" class="tombol tombol--garis">Batal</a>
        </div>
    </form>
@endsection
