<table style="width:100%;border-bottom:0.4mm solid #087f7a;font-family:{{ $font }};color:#16394a;"><tr>
<td style="width:48%;padding-bottom:4mm"><img src="var:logo" style="width:65mm"></td>
<td style="width:52%;text-align:right;vertical-align:middle;padding-bottom:4mm;font-size:9pt;line-height:1.4">
<b>{{ $document->locale === 'en' ? strtoupper(__('team.hr_department')) : __('team.hr_department') }}</b><br>
{{ __('team.brand') }}<br>
{{ preg_replace('#^https?://#', '', $letterhead['website']) }}
@if(count($letterhead['phones']))<br>{{ __('team.query') }}: {{ implode(', ', $letterhead['phones']) }}@endif
</td></tr></table>
