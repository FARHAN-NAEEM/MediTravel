<!doctype html><html lang="{{ $document->locale }}"><head><meta charset="utf-8"><style>
body { font-family: {{ $document->locale === 'bn' ? 'bengali' : 'freeserif' }}; color: #16394a; font-size: 11pt; line-height: 1.5; }
h1 { text-align: center; font-size: 21pt; margin: 9mm 0 7mm; }
h2 { font-size: 15pt; color: #087f7a; }
.muted { color: #536571; font-size: 9pt; }
.statement { margin: 5mm 0; color: #182b32; line-height: 1.65; word-wrap: break-word; }
table { width: 100%; border-collapse: collapse; } td { vertical-align: top; padding: 2mm 0; }
.reference td { border-bottom: 0.2mm solid #d2e2e4; font-size: 9pt; }
.identity { background: #f3f8f8; margin: 4mm 0; }
.identity td { padding: 2mm 3mm; font-size: 10pt; }
.approval { margin-top: 6mm; page-break-inside: avoid; }
.approval td { vertical-align: bottom; font-size: 9pt; }
.caption { font-size: 8pt; color: #43616b; }
.draft { color: #aa2020; text-align: center; font-weight: bold; }
</style></head><body>
@if($draft)<div class="draft">{{ __('team.draft_mark') }}</div>@endif
<table class="reference"><tr><td>{{ __('team.number') }}: <b>{{ $document->number }}</b></td><td style="text-align:right">{{ __('team.issue_date') }}: {{ $snapshot['issue_date'] }}</td></tr></table>
<h1>{{ __('team.noc') }}</h1>
<p>{{ __('team.recipient') }}: {{ $document->recipient }}</p>
<p><b>{{ __('team.noc_subject') }}: {{ $document->purpose }}</b></p>
<table class="identity">
<tr><td>{{ __('team.name') }}</td><td><b>{{ $snapshot['name'.$suffix] }}</b></td></tr>
<tr><td>{{ __('team.employee_id') }}</td><td>{{ $snapshot['employee_number'] }}</td></tr>
<tr><td>{{ __('team.designation') }}</td><td>{{ $snapshot['designation'.$suffix] }}</td></tr>
@if($snapshot['joined_at'])<tr><td>{{ __('team.joined') }}</td><td>{{ $snapshot['joined_at'] }}</td></tr>@endif
@if($document->period_from)
<tr><td>{{ __('team.period_from') }}</td><td>{{ $document->period_from->format('Y-m-d') }}</td></tr>
<tr><td>{{ __('team.period_to') }}</td><td>{{ $document->period_to->format('Y-m-d') }}</td></tr>
@endif
</table>
<div class="statement">{!! nl2br(e($document->statement)) !!}</div>
<table class="approval"><tr><td style="width:39%">
<img src="{{ $snapshot['signature'] }}" style="height:15mm;max-width:55mm"><br>
<b>{{ $document->signatory }}</b><br>{{ $document->signatory_designation }}<br>{{ __('team.brand') }}
</td><td style="width:19%;text-align:center">
@if($snapshot['seal'])<img src="{{ $snapshot['seal'] }}" style="height:23mm;max-width:30mm"><br><span class="caption">{{ __('team.seal') }}</span>@endif
</td><td style="width:21%;text-align:center"><img src="{{ $qr }}" style="width:29mm;height:29mm"><br><span class="caption">{{ __('team.about_qr') }}</span></td>
<td style="width:21%;text-align:center"><img src="{{ $verifyQr }}" style="width:29mm;height:29mm"><br><span class="caption">{{ __('team.verify_at') }}</span></td></tr></table>
<p class="muted">{{ __('team.expiry') }}: {{ $document->expires_at?->format('Y-m-d') ?? __('team.no_expiry') }}</p>
@if(! $compactOffices && count($letterhead['offices']))
<pagebreak />
<h2>{{ __('team.office_directory') }}</h2>
@include('team.pdf.noc-offices', ['offices' => $letterhead['offices'], 'columns' => 2])
@endif
</body></html>
