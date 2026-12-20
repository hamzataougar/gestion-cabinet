@extends('pdf._layout')
@section('content')
<table style="width:100%"><tr>
  <td class="patient">
    <strong>{{ $patient->first_name }} {{ $patient->last_name }}</strong>
    @if($patient->birth_date) · {{ $patient->birth_date->age }} ans @endif
    @if($patient->sex) · {{ $patient->sex->value === 'female' ? 'F' : 'M' }} @endif
  </td>
  <td style="text-align:right;width:40%;white-space:nowrap">{{ ucfirst($cabinet->city?->name_fr ?? '') }}, le {{ $prescription->issued_on->locale('fr')->isoFormat('D MMMM YYYY') }}</td>
</tr></table>

<div class="title">Ordonnance</div>

@foreach($items as $i => $item)
<div style="margin-bottom:10px">
  <strong>{{ $loop->iteration }}. {{ $item->drug_label }}</strong>
  @if($item->quantity) <span class="muted">— {{ $item->quantity }}</span>@endif
  @if(! $item->is_substitutable) <span class="muted">(non substituable)</span>@endif
  <div style="margin-left:14px">{{ $item->dosage }}@if($item->duration_days), pendant {{ $item->duration_days }} jour{{ $item->duration_days > 1 ? 's' : '' }}@endif</div>
  @if($item->instructions)<div style="margin-left:14px" class="muted">{{ $item->instructions }}</div>@endif
</div>
@endforeach

@if($prescription->notes)<p style="margin-top:10px">{{ $prescription->notes }}</p>@endif

@include('pdf._sign', ['withSignature' => $prescription->status->value !== 'cancelled'])

<table class="verify"><tr>
  <td style="width:22mm"><img src="{{ $qr }}" style="width:20mm;height:20mm"></td>
  <td class="muted">Ordonnance vérifiable en ligne<br>Code : <strong style="color:#0F2E2E;letter-spacing:1px">{{ $prescription->verification_code }}</strong><br>{{ $verifyUrl }}</td>
</tr></table>
@endsection
