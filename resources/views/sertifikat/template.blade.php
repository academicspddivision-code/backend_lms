<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
  @page { margin: 0; }
  @font-face { font-family: "Montserrat"; font-weight: 400; src: url("{{ storage_path('fonts/Montserrat-Regular.ttf') }}") format("truetype"); }
  @font-face { font-family: "Montserrat"; font-weight: 700; src: url("{{ storage_path('fonts/Montserrat-Bold.ttf') }}") format("truetype"); }
  body { margin: 0; font-family: Montserrat, DejaVu Sans, sans-serif; }
  .abs { position: absolute; }
</style>
</head>
<body>
<img class="abs" src="{{ $latar }}" alt="" style="left:0; top:0; width:{{ $lebar }}mm; height:{{ $tinggi }}mm;">
@foreach($elemen as $e)
  @if($e['jenis'] === 'qr')
    @if($qr)<img class="abs" src="{{ $qr }}" alt="" style="left:{{ $e['x'] }}mm; top:{{ $e['y'] }}mm; width:{{ $e['w'] }}mm; height:{{ $e['w'] }}mm;">@endif
  @else
    <div class="abs" style="left:{{ $e['x'] }}mm; top:{{ $e['y'] }}mm; width:{{ $e['w'] }}mm; font-size:{{ $e['ukuran'] }}pt; color:{{ $e['warna'] }}; text-align:{{ $e['rata'] }}; font-weight:{{ $e['tebal'] ? 700 : 400 }}; letter-spacing:{{ $e['spasi'] }}pt; line-height:1.2;{{ $e['sebaris'] ? ' white-space:nowrap;' : '' }}">{{ $e['teks'] }}</div>
  @endif
@endforeach
@if($cap)
  <div class="abs" style="left:0; top:6mm; width:{{ $lebar - 10 }}mm; text-align:right; font-size:20pt; font-weight:700; color:#c0392b;">{{ $cap }}</div>
@endif
</body>
</html>
