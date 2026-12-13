<!doctype html><html lang="{{ $document->locale }}"><head><meta charset="utf-8"><style>
body { font-family: {{ $document->locale === 'bn' ? 'bengali' : 'freeserif' }}; color: #143a45; text-align: center; font-size: 8pt; }
.logo { width: 35mm; } .portrait { height: 24mm; width: 24mm; }
.name { font-size: {{ mb_strlen($snapshot['name'.$suffix]) > 35 ? '9' : '11' }}pt; font-weight: bold; margin: 2mm 0 1mm; }
.role { font-size: 8pt; margin: 0; } .number { color: #087c72; font-size: 10pt; margin: 2mm 0; }
.rule { border-top: 1mm solid #087c72; margin-top: 2mm; padding-top: 2mm; }
.small { font-size: 7pt; } .draft { color: #a92020; font-weight: bold; }
.card-face { position: absolute; top: 3mm; left: 4mm; width: 46mm; height: 79mm; overflow: auto; text-align: center; }
</style></head><body>
<div class="card-face">
<img class="logo" src="{{ $logo }}"><div class="rule"></div>
@if($draft)<div class="draft">{{ __('team.draft_mark') }}</div>@endif
<img class="portrait" src="{{ $snapshot['photo'] }}">
<div class="name">{{ $snapshot['name'.$suffix] }}</div>
<p class="role">{{ $snapshot['designation'.$suffix] }}</p>
<p class="number"><span class="small">{{ __('team.employee_id') }}:</span><br>{{ $snapshot['employee_number'] }}</p>
<div class="small">{{ __('team.issue_date') }}: {{ $snapshot['issue_date'] }}<br>{{ __('team.expiry') }}: {{ $document->expires_at?->format('Y-m-d') ?? __('team.no_expiry') }}</div>
<img src="{{ $snapshot['signature'] }}" style="height:7mm;max-width:28mm"><div class="small">{{ __('team.authorized') }}</div>
</div>
<pagebreak />
<div class="card-face">
<img class="logo" src="{{ $logo }}"><div class="rule"></div>
@if($draft)<div class="draft">{{ __('team.draft_mark') }}</div>@endif
<table style="width:100%;text-align:center;font-size:7pt"><tr>
<td><img src="{{ $qr }}" style="width:21mm;height:21mm"><br>{{ __('team.about_qr') }}</td>
<td><img src="{{ $verifyQr }}" style="width:21mm;height:21mm"><br>{{ __('team.verify_at') }}</td>
</tr></table>
<p class="small">{{ __('team.id_notice') }}</p>
<p class="small">{{ __('team.number') }}: {{ $document->number }}</p>
<p class="small">{{ parse_url($snapshot['about_url'], PHP_URL_HOST) }}</p>
</div>
</body></html>
