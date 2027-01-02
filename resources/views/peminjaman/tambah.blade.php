{{-- Form pencatatan peminjaman (FR-06, FR-07, FR-09, Gambar 4.4). --}}
@extends('layouts.app')

@section('judul', 'Catat peminjaman')

@section('isi')
    <h1>Catat peminjaman</h1>

    <form method="POST" action="{{ route('peminjaman.store') }}" id="form-peminjaman" novalidate>
        @csrf
        @include('peminjaman.form')

        <div class="grup-tombol">
            <button type="submit" class="tombol">Simpan</button>
            <a href="{{ route('peminjaman.index') }}" class="tombol tombol--garis">Batal</a>
        </div>
    </form>
@endsection
