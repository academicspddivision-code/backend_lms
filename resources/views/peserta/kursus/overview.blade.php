@extends('layouts.peserta.template')

@section('content')
<div class="container mt-4">
    <h3 class="mb-4">{{ $course->nama_kelas }}</h3>
    @include('peserta.kursus.partials.overview-content', ['course' => $course])
</div>
@endsection