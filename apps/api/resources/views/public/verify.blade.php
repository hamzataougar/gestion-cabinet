<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>Vérification · Tabib Pro</title>
<style>
  body{margin:0;background:#F7F6F1;font-family:Inter,system-ui,sans-serif;color:#1B2B2B}
  main{max-width:520px;margin:0 auto;padding:32px 20px}
  .card{background:#FFFEFA;border:1.5px solid #E2DED2;border-radius:18px;padding:24px}
  .ok{background:#E6F1EC;color:#145746}.ko{background:#FBE9E3;color:#B4442A}
  .badge{display:inline-block;padding:6px 14px;border-radius:99px;font-weight:600;margin-bottom:14px}
  h1{font-size:24px;margin:0 0 4px;color:#0F2E2E} dl{display:grid;grid-template-columns:auto 1fr;gap:6px 16px;margin:16px 0}
  dt{color:#5B6B6B} ul{padding-left:18px} .brand{font-weight:700;color:#176B57;margin-bottom:18px}
  code{letter-spacing:2px;font-weight:700}
</style>
</head>
<body><main>
<p class="brand">Tabib Pro · Vérification</p>
<div class="card">
@if(! $record)
  <span class="badge ko">Document introuvable</span>
  <h1>Code <code>{{ $code }}</code></h1>
  <p>Aucun document ne correspond à ce code. Vérifiez la saisie ou contactez le cabinet émetteur.</p>
@elseif($cancelled)
  <span class="badge ko">Ordonnance annulée</span>
  <h1>{{ $kind }}</h1>
  <p>Ce document a été annulé par le praticien. Il ne doit pas être délivré.</p>
@else
  <span class="badge ok">✓ Document authentique</span>
  <h1>{{ $kind }}</h1>
  <dl>
    <dt>Praticien</dt><dd>{{ $record->practitioner->fullName() }}</dd>
    <dt>Cabinet</dt><dd>{{ $record->cabinet->name }}</dd>
    <dt>Date</dt><dd>{{ $record->issued_on->locale('fr')->isoFormat('D MMMM YYYY') }}</dd>
    <dt>Patient</dt><dd>{{ $initials }}</dd>
    <dt>Code</dt><dd><code>{{ $code }}</code></dd>
  </dl>
  @if($items->isNotEmpty())
    <p><strong>Médicaments prescrits</strong></p>
    <ul>@foreach($items as $i)<li>{{ $i->drug_label }} @if($i->quantity)— {{ $i->quantity }}@endif</li>@endforeach</ul>
  @endif
@endif
</div>
</main></body></html>
