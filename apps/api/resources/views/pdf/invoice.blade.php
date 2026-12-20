@extends('pdf._layout')
@section('content')
@php($fmt = fn ($n) => number_format((float) $n, 2, ',', ' '))
@php($methods = ['cash' => 'Espèces', 'card' => 'Carte', 'cheque' => 'Chèque', 'transfer' => 'Virement', 'other' => 'Autre'])
<table style="width:100%;margin-bottom:14px"><tr>
  <td>
    <div class="title" style="text-align:left;margin:0 0 4px">{{ $invoice->status->value === 'paid' ? 'Facture acquittée' : 'Facture' }}</div>
    <div>N° <strong>{{ $invoice->number }}</strong> · {{ $invoice->issued_on->locale('fr')->isoFormat('D MMMM YYYY') }}</div>
    @if($cabinet->ice)<div class="muted">ICE : {{ $cabinet->ice }}</div>@endif
  </td>
  <td class="patient" style="width:45%">
    <span class="muted">Patient</span><br>
    <strong>{{ $patient->first_name }} {{ $patient->last_name }}</strong><br>
    <span class="muted">Dossier {{ $patient->file_number }}@if($invoice->insurer) · {{ $invoice->insurer->name }}@endif</span>
  </td>
</tr></table>

<table style="width:100%;border-collapse:collapse">
  <thead><tr style="background:#0F2E2E;color:#fff">
    <th style="text-align:left;padding:6px">Désignation</th><th style="padding:6px;width:12%">Qté</th>
    <th style="text-align:right;padding:6px;width:18%">P.U. (MAD)</th><th style="text-align:right;padding:6px;width:18%">Total (MAD)</th>
  </tr></thead>
  <tbody>
  @foreach($invoice->invoiceItems->sortBy('sort_order') as $l)
    <tr style="border-bottom:1px solid #E2DED2">
      <td style="padding:6px">{{ $l->label }}@if((float) $l->discount > 0)<br><span class="muted">Remise {{ $fmt($l->discount) }}</span>@endif</td>
      <td style="padding:6px;text-align:center">{{ rtrim(rtrim(number_format((float) $l->quantity, 2, ',', ''), '0'), ',') }}</td>
      <td style="padding:6px;text-align:right">{{ $fmt($l->unit_price) }}</td>
      <td style="padding:6px;text-align:right">{{ $fmt($l->total) }}</td>
    </tr>
  @endforeach
  </tbody>
</table>

<table style="width:45%;margin-left:55%;margin-top:10px">
  @if((float) $invoice->discount_amount > 0)
  <tr><td>Sous-total</td><td style="text-align:right">{{ $fmt($invoice->subtotal) }}</td></tr>
  <tr><td>Remise</td><td style="text-align:right">− {{ $fmt($invoice->discount_amount) }}</td></tr>
  @endif
  <tr><td><strong>Total</strong></td><td style="text-align:right"><strong>{{ $fmt($invoice->total) }} MAD</strong></td></tr>
  <tr><td>Réglé</td><td style="text-align:right">{{ $fmt($invoice->amount_paid) }}</td></tr>
  <tr><td>Reste à payer</td><td style="text-align:right">{{ $fmt((float) $invoice->total - (float) $invoice->amount_paid) }}</td></tr>
</table>

@if($invoice->payments->isNotEmpty())
<p class="muted" style="margin-top:14px">Règlements :
  @foreach($invoice->payments as $p){{ $methods[$p->method->value] ?? $p->method->value }} {{ $fmt($p->amount) }} MAD le {{ $p->paid_at->timezone($cabinet->timezone)->format('d/m/Y') }}@if($p->reference) (réf. {{ $p->reference }})@endif{{ $loop->last ? '' : ' · ' }}@endforeach
</p>
@endif
<p class="muted" style="margin-top:8px">Actes médicaux exonérés de TVA (article 91 du Code général des impôts).</p>
@if($invoice->notes)<p>{{ $invoice->notes }}</p>@endif
@include('pdf._sign', ['withSignature' => false])
@endsection
