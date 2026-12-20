@php($imgs = array_values(array_filter([$withSignature ?? true ? $signature : null, $stamp])))
<div class="sign">
  <div class="sign-name">{{ $practitioner?->fullName() }}</div>
@if($imgs)
  <table class="sign-imgs"><tr>
    <td></td>
    @foreach($imgs as $img)<td style="width:45mm"><img src="{{ $img }}"></td>@endforeach
  </tr></table>
@else
  <span class="muted">Signature et cachet</span><br><br><br>
@endif
</div>
