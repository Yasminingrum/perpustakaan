{{-- Form ubah anggota beserta akunnya (FR-20). --}}
@extends('layouts.app')

@section('judul', 'Ubah anggota')

@section('isi')
    <h1>Ubah anggota {{ $anggota->nomor_anggota }}</h1>

    <form method="POST" action="{{ route('anggota.update', $anggota) }}" novalidate>
        @csrf
        @method('PUT')
        @include('anggota.form')

        <div class="grup-tombol">
            <button type="submit" class="tombol">Simpan</button>
            <a href="{{ route('anggota.index') }}" class="tombol tombol--garis">Batal</a>
        </div>
    </form>
@endsection
