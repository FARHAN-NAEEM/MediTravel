<div style="font-family:{{ $font }};color:#16394a;border-top:0.2mm solid #bdd7d9;padding-top:2mm">
@if($compactOffices && count($letterhead['offices']))
@include('team.pdf.noc-offices', ['offices' => $letterhead['offices'], 'columns' => max(1, count($letterhead['offices']))])
@endif
@if(count($letterhead['emails']))
<div style="background:#f0f7f7;text-align:center;padding:2mm;font-size:9pt;line-height:1.4">
<b style="color:#087f7a">{{ __('team.central_contact') }} | {{ __('team.brand') }}</b><br>
@foreach($letterhead['emails'] as $email)
{{ $email['label'.$suffix] ?: $email['label'] }}: <b>{{ $email['value'] }}</b>@if(! $loop->last)<br>@endif
@endforeach
</div>
@endif
<table style="width:100%;font-size:8pt;color:#536571;margin-top:2mm"><tr><td>{{ $document->number }}</td>
@if($draft)<td style="text-align:center;color:#a62626">{{ __('team.draft_mark') }}</td>@endif
<td style="text-align:right">{{ __('team.page') }} {PAGENO} / {nbpg}</td></tr></table>
</div>
