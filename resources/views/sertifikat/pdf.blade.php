<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
  @page { margin: 0; }
  @font-face { font-family: "Montserrat"; font-weight: 400; src: url("{{ storage_path('fonts/Montserrat-Regular.ttf') }}") format("truetype"); }
  @font-face { font-family: "Montserrat"; font-weight: 700; src: url("{{ storage_path('fonts/Montserrat-Bold.ttf') }}") format("truetype"); }
  body { margin: 0; font-family: Montserrat, DejaVu Sans, sans-serif; color: #1e293b; }
  .strip { position: absolute; left: 0; top: 0; width: 9mm; height: 210mm; background: #6C63FF; }
  .abs { position: absolute; left: 30mm; width: 240mm; }
</style>
</head>
<body>
@php
  $nama = $c->nama_penerima ?: $c->user?->name;
  $judul = $c->judul ?: '-';
  $besar = mb_strlen($nama) > 34 ? 26 : 36;
  $ukuranJudul = mb_strlen($judul) > 90 ? 13 : (mb_strlen($judul) > 55 ? 16 : 20);
@endphp
<div class="strip"></div>
<div class="abs" style="top:20mm; font-size:15px; font-weight:700; color:#6C63FF;">{{ $lembaga }}</div>
<div class="abs" style="top:34mm; font-size:40px; font-weight:700;">Sertifikat</div>
<div class="abs" style="top:52mm; font-size:13px; color:#64748b;">Nomor {{ $c->kode_sertifikat }}</div>
<div class="abs" style="top:70mm; font-size:14px;">Diberikan kepada</div>
<div class="abs" style="top:78mm; font-size:{{ $besar }}px; font-weight:700; line-height:1.15;">{{ $nama }}</div>
<div class="abs" style="top:102mm; font-size:14px;">atas keikutsertaan dan penyelesaian {{ $c->course_id ? 'kursus' : 'kegiatan' }}</div>
<div class="abs" style="top:110mm; font-size:{{ $ukuranJudul }}px; font-weight:700; line-height:1.3;">{{ $judul }}</div>
<div class="abs" style="top:140mm; font-size:13px;">{{ $c->tanggal_terbit->locale('id')->translatedFormat('j F Y') }}</div>
<div class="abs" style="top:172mm; width:95mm; border-top:1px solid #1e293b; padding-top:2mm;">
  <div style="font-size:14px; font-weight:700;">{{ $c->penandatangan }}</div>
  <div style="font-size:12px; color:#64748b;">{{ $c->jabatan_penandatangan }}</div>
</div>
@if($qr)
  <img src="{{ $qr }}" alt="" style="position:absolute; left:240mm; top:152mm; width:30mm; height:30mm;">
  <div style="position:absolute; left:215mm; top:183mm; width:55mm; text-align:right; font-size:10px; color:#64748b;">Pindai untuk memeriksa keaslian</div>
@endif
@if($c->revoked_at || ! $c->exists)
  <div style="position:absolute; left:150mm; top:34mm; width:120mm; text-align:right; font-size:26px; font-weight:700; color:#c0392b;">{{ $c->exists ? 'DICABUT' : 'CONTOH' }}</div>
@endif
</body>
</html>
