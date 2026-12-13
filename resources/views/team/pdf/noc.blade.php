<!doctype html><html lang="{{ $document->locale }}"><head><meta charset="utf-8"><style>
body { font-family: {{ $document->locale === 'bn' ? 'bengali' : 'freeserif' }}; color: #173b45; font-size: 12pt; line-height: 1.7; }
h1 { text-align: center; font-size: 22pt; margin: 10mm 0; }
.header { border-bottom: 1mm solid #0d7d74; padding-bottom: 4mm; }
.muted { color: #536571; font-size: 10pt; } .statement { margin: 7mm 0; }
table { width: 100%; } td { vertical-align: top; padding: 2mm 0; }
.draft { color: #aa2020; text-align: center; font-weight: bold; }
</style></head><body>
<div class="header"><img src="{{ $logo }}" style="width:55mm"></div>
@if($draft)<div class="draft">{{ __('team.draft_mark') }}</div>@endif
<table><tr><td>{{ __('team.number') }}: {{ $document->number }}</td><td style="text-align:right">{{ __('team.issue_date') }}: {{ $snapshot['issue_date'] }}</td></tr></table>
<h1>{{ __('team.noc') }}</h1>
<p>{{ __('team.recipient') }}: {{ $document->recipient }}</p>
<p><b>{{ __('team.noc_subject') }}: {{ $document->purpose }}</b></p>
<p>{{ __('team.body_intro') }}</p>
<table>
<tr><td>{{ __('team.name') }}</td><td><b>{{ $snapshot['name'.$suffix] }}</b></td></tr>
<tr><td>{{ __('team.employee_id') }}</td><td>{{ $snapshot['employee_number'] }}</td></tr>
<tr><td>{{ __('team.designation') }}</td><td>{{ $snapshot['designation'.$suffix] }}</td></tr>
@if($snapshot['joined_at'])<tr><td>{{ __('team.joined') }}</td><td>{{ $snapshot['joined_at'] }}</td></tr>@endif
@if($document->period_from)<tr><td>{{ __('team.validity') }}</td><td>{{ $document->period_from->format('Y-m-d') }} / {{ $document->period_to?->format('Y-m-d') }}</td></tr>@endif
</table>
<div class="statement">{!! nl2br(e($document->statement)) !!}</div>
<table><tr><td style="width:65%">
<img src="{{ $snapshot['signature'] }}" style="height:17mm;max-width:60mm"><br>
<b>{{ $document->signatory }}</b><br>{{ $document->signatory_designation }}<br>{{ __('team.brand') }}
@if($snapshot['seal'])<br><img src="{{ $snapshot['seal'] }}" style="height:22mm;max-width:40mm">@endif
</td><td style="text-align:right"><img src="{{ $qr }}" style="width:30mm;height:30mm"><br><span class="muted">{{ __('team.about_qr') }}</span></td></tr></table>
<p class="muted">{{ __('team.expiry') }}: {{ $document->expires_at?->format('Y-m-d') ?? __('team.no_expiry') }}<br>
{{ __('team.verify_at') }}: <a href="{{ $snapshot['verify_url'] }}">{{ $snapshot['verify_url'] }}</a></p>
</body></html>
