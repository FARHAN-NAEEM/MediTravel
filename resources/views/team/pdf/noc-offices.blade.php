@foreach(array_chunk($offices, $columns) as $row)
<table style="width:100%;border-collapse:collapse;page-break-inside:avoid"><tr>
@foreach($row as $office)
<td style="width:{{ 100 / $columns }}%;vertical-align:top;padding:2mm 3mm 2mm 0;font-size:9pt;line-height:1.4">
<b style="color:#087f7a">{{ $office['name'.$suffix] ?: $office['name'] }}</b><br>
{!! nl2br(e($office['address'.$suffix] ?: $office['address'])) !!}
@if($office['phone'])<br>{{ __('team.office_phone') }}: {{ $office['phone'] }}@endif
</td>
@endforeach
@if(count($row) < $columns)<td style="width:{{ 100 / $columns }}%"></td>@endif
</tr></table>
@endforeach
