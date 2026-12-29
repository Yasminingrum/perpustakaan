{{-- Form tambah anggota beserta akunnya (FR-20). --}}
@extends('layouts.app')

@section('judul', 'Tambah anggota')

@section('isi')
    <h1>Tambah anggota</h1>

    <form method="POST" action="{{ route('anggota.store') }}" novalidate>
        @csrf
        @include('anggota.form')

        <div class="grup-tombol">
            <button type="submit" class="tombol">Simpan</button>
            <a href="{{ route('anggota.index') }}" class="tombol tombol--garis">Batal</a>
        </div>
    </form>
@endsection
