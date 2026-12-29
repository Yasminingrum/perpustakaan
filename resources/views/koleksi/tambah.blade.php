{{-- Form tambah koleksi (FR-16). --}}
@extends('layouts.app')

@section('judul', 'Tambah koleksi')

@section('isi')
    <h1>Tambah koleksi</h1>

    <form method="POST" action="{{ route('koleksi.store') }}" novalidate>
        @csrf
        @include('koleksi.form')

        <div class="grup-tombol">
            <button type="submit" class="tombol">Simpan</button>
            <a href="{{ route('koleksi.index') }}" class="tombol tombol--garis">Batal</a>
        </div>
    </form>
@endsection
