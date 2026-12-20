@extends('pdf._layout')
@section('content')
<div style="text-align:right">{{ ucfirst($cabinet->city?->name_fr ?? '') }}, le {{ $document->issued_on->locale('fr')->isoFormat('D MMMM YYYY') }}</div>
<div class="title">{{ $title }}</div>
<div style="line-height:1.6;text-align:justify">{!! nl2br(e($document->content)) !!}</div>
@if(in_array($document->type->value, ['certificate', 'sick_leave']))
<p style="margin-top:12px">{{ $document->type->value === 'certificate' ? 'Certificat' : 'Arrêt' }} établi à la demande de l’intéressé(e) et remis en main propre pour servir et valoir ce que de droit.</p>
@endif
@include('pdf._sign')
<table class="verify"><tr>
  <td style="width:22mm"><img src="{{ $qr }}" style="width:20mm;height:20mm"></td>
  <td class="muted">Document vérifiable en ligne<br>Code : <strong style="color:#0F2E2E;letter-spacing:1px">{{ $document->verification_code }}</strong><br>{{ $verifyUrl }}</td>
</tr></table>
@endsection
