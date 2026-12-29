{{-- Form ubah koleksi (FR-16, FR-19). --}}
@extends('layouts.app')

@section('judul', 'Ubah koleksi')

@section('isi')
    <h1>Ubah koleksi {{ $koleksi->kode }}</h1>

    <form method="POST" action="{{ route('koleksi.update', $koleksi) }}" novalidate>
        @csrf
        @method('PUT')
        @include('koleksi.form')

        <div class="grup-tombol">
            <button type="submit" class="tombol">Simpan</button>
            <a href="{{ route('koleksi.index') }}" class="tombol tombol--garis">Batal</a>
        </div>
    </form>
@endsection
