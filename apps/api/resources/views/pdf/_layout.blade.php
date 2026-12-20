<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<style>
  @page { margin: 14mm 12mm 16mm; }
  body { font-family: DejaVu Sans, sans-serif; font-size: 10pt; color: #1B2B2B; }
  .head { border-bottom: 2px solid #176B57; padding-bottom: 8px; margin-bottom: 10px; }
  .head table { width: 100%; }
  .doc-name { font-size: 13pt; font-weight: bold; color: #0F2E2E; }
  .muted { color: #5B6B6B; font-size: 8.5pt; }
  .title { text-align: center; font-size: 12pt; font-weight: bold; letter-spacing: 2px; color: #176B57; margin: 10px 0 12px; text-transform: uppercase; }
  .patient { background: #F2F7F4; padding: 6px 8px; margin-bottom: 12px; }
  .foot { position: fixed; bottom: -8mm; left: 0; right: 0; text-align: center; font-size: 7.5pt; color: #5B6B6B; border-top: 1px solid #E2DED2; padding-top: 3px; }
  .verify { margin-top: 14px; }
  .verify td { vertical-align: middle; }
  .sign { text-align: right; margin-top: 18px; }
  .sign-name { margin-bottom: 2mm; }
  .sign-imgs { width: 100%; border-collapse: collapse; }
  .sign-imgs td { text-align: right; vertical-align: middle; padding: 0; }
  .sign-imgs img { max-height: 22mm; max-width: 42mm; }
</style>
</head>
<body>
<div class="head">
  <table><tr>
    @if($logo)<td style="width:24mm"><img src="{{ $logo }}" style="max-width:21mm;max-height:18mm"></td>@endif
    <td style="width:{{ $logo ? 44 : 58 }}%">
      <div class="doc-name">{{ $practitioner?->fullName() }}</div>
      <div>{{ $layout['header'] ?? $practitioner?->specialty?->name_fr }}</div>
      @if($practitioner?->inpe)<div class="muted">INPE : {{ $practitioner->inpe }} @if($practitioner->order_number) · Ordre : {{ $practitioner->order_number }} @endif</div>@endif
    </td>
    <td style="text-align:right" class="muted">
      <strong style="color:#0F2E2E">{{ $cabinet->name }}</strong><br>
      {{ $cabinet->address }}<br>{{ trim(($cabinet->postal_code ?? '').' '.($cabinet->city?->name_fr ?? '')) }}<br>
      @if($cabinet->phone)Tél. {{ $cabinet->phone }}@endif
    </td>
  </tr></table>
</div>
@yield('content')
<div class="foot">{{ $layout['footer'] ?? ($cabinet->name.' · '.$cabinet->address) }}</div>
</body>
</html>
