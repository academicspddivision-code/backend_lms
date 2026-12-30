<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <style>
    @page { margin: 0; }
    html, body { margin: 0; padding: 0; }
    @font-face { font-family: "Montserrat"; font-weight: 400; src: url("{{ storage_path('fonts/Montserrat-Regular.ttf') }}") format("truetype"); }
    @font-face { font-family: "Montserrat"; font-weight: 700; src: url("{{ storage_path('fonts/Montserrat-Bold.ttf') }}") format("truetype"); }

    body { font-family: Montserrat, DejaVu Sans, sans-serif; font-size: 13px; line-height: 1.25; color: #111; }
    .kotak { position: absolute; border: 1.4px solid #111; background: #fff; }
    .kiri { left: 9mm; width: 42mm; }
    .kanan { position: absolute; left: 67mm; width: 130mm; }

    table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    th, td { border: 1.4px solid #111; padding: 0 3.5mm; vertical-align: middle; word-wrap: break-word; }
    th { font-weight: 700; text-align: center; }
    .l { font-weight: 700; text-align: left; }
    .c { text-align: center; }
    .b { font-weight: 700; }
    .judul { position: absolute; left: -61mm; top: 74.5mm; width: 162mm; height: 14mm; transform: rotate(-90deg); text-align: center; font-size: 53px; line-height: 14mm; font-weight: 700; letter-spacing: 5px; white-space: nowrap; }
    .kecil { text-align: center; font-weight: 700; font-size: 11.5px; letter-spacing: 1.5px; }
  </style>
</head>
<body>
@php
  $v = fn ($k) => mb_strtoupper((string) data_get($payload, $k, '-'));
  $skor = data_get($payload, 'scores.avg_project', '-');
  $skor = is_numeric($skor) ? rtrim(rtrim(number_format((float) $skor, 2, ',', ''), '0'), ',') : $skor;
  $catatan = data_get($payload, 'mentor_note.note') ?: '-';
  $catatan = mb_strtoupper($catatan);
  $n = mb_strlen($catatan);
  // Long texts get a smaller font so the sheet always stays one page
  $uk = fn ($t, $batas, $besar, $kecil) => mb_strlen($t) > $batas ? $kecil : $besar;
  $gambar = fn ($f) => 'data:image/png;base64,'.base64_encode(file_get_contents(public_path("assets/img/rapor/{$f}.png")));
@endphp

@if(data_get($payload, 'draft'))
  <div style="position:absolute; left:67mm; top:4mm; width:130mm; text-align:center; color:#c0392b; font-weight:700;">DRAF - BELUM DITERBITKAN</div>
@endif

{{-- Left column --}}
<div class="kotak kiri" style="top:12mm; height:163mm;"><div class="judul">RAPOR SISWA</div></div>
<div class="kotak kiri" style="top:180mm; height:34mm;">
  @if(!empty($qrDataUri))<img src="{{ $qrDataUri }}" alt="QR" style="position:absolute; left:7.5mm; top:3.5mm; width:27mm; height:27mm;">@endif
</div>
<div class="kotak kiri" style="top:219mm; height:67mm;">
  <div class="kecil" style="margin-top:4mm;">REPORT BY:</div>
  <img src="{{ $gambar('codingmu') }}" alt="CodingMu" style="position:absolute; left:3.5mm; top:10mm; width:35mm;">
  <div class="kecil" style="position:absolute; top:32mm; left:0; width:42mm;">MEMBER OF :</div>
  <img src="{{ $gambar('anagata') }}" alt="Anagata Academy" style="position:absolute; left:4mm; top:39mm; width:34mm;">
</div>

{{-- Right column --}}
<div class="kanan" style="top:12mm;">
  <table>
    <colgroup><col style="width:33%"><col style="width:34%"><col style="width:33%"></colgroup>
    <tr><th colspan="3" style="height:13mm;">DATA SISWA</th></tr>
    <tr><td class="l" style="height:14mm;">NAMA</td><td colspan="2" class="b" style="font-size:{{ $uk($v('student.name'), 32, 13, 11) }}px;">{{ $v('student.name') }}</td></tr>
    <tr><td class="l" style="height:18mm;">KELAS</td><td class="c" style="font-size:{{ $uk($v('student.kelas_label'), 14, 13, 11) }}px;">{{ $v('student.kelas_label') }}</td><td class="c">{{ $v('semester.label') }}</td></tr>
    <tr><td class="l" style="height:14mm;">SEKOLAH</td><td colspan="2" style="font-size:{{ $uk($v('school.name'), 50, 13, 10) }}px;">{{ $v('school.name') }}</td></tr>
    <tr><td class="l" style="height:18mm;">PROGRAM</td><td colspan="2" style="font-size:{{ $uk($v('course.title'), 50, 13, 10) }}px;">{{ $v('course.title') }}</td></tr>
  </table>
</div>

<div class="kanan" style="top:95.5mm;">
  <table class="c">
    <tr><th style="height:15mm;">HADIR</th><th>SAKIT</th><th>IZIN</th><th>ALPHA</th></tr>
    <tr>@foreach(['hadir', 'sakit', 'izin', 'alpha'] as $k)<td class="b c" style="height:18mm; font-size:15px;">{{ data_get($payload, 'attendance.summary.'.$k, '-') }}</td>@endforeach</tr>
  </table>
</div>

<div class="kanan" style="top:135mm;">
  <table>
    <colgroup><col style="width:63%"><col style="width:37%"></colgroup>
    <tr><th colspan="2" style="height:13mm;">DETAIL PEMBELAJARAN</th></tr>
    @foreach([
      ['PLATFORM', $v('course.platform'), 15], ['KATEGORI', $v('course.category'), 20], ['NILAI RATA-RATA PROYEK DIGITAL', $skor, 20],
      ['PEMAHAMAN LOGIKA ALGORITMA DAN COMPUTATIONAL THINKING', $v('scores.logic_ct'), 26], ['KREATIVITAS', $v('scores.creativity'), 26],
    ] as [$label, $isi, $tinggi])
      <tr><td class="l" style="height:{{ $tinggi }}mm; font-size:14px;">{{ $label }}</td><td style="font-size:{{ $uk((string) $isi, 30, 14, 10) }}px;">{{ $isi }}</td></tr>
    @endforeach
  </table>
</div>

<div class="kotak" style="left:67mm; top:264mm; width:130mm; height:24mm; border-color:#999; overflow:hidden;">
  <div style="padding:8mm 4mm 0; color:#0b4f4a; font-size:{{ $n > 260 ? 7.5 : ($n > 130 ? 9 : ($n > 80 ? 11 : 13)) }}px; line-height:1.2;">{{ $catatan }}</div>
</div>
<div class="kotak c b" style="left:72mm; top:258.5mm; width:46mm; height:11mm; line-height:1.15; font-size:12px;"><div style="margin-top:1.6mm;">CATATAN<br>MENTOR</div></div>
</body>
</html>
