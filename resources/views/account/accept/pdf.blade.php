<table width="100%" cellpadding="4" style="color:#273f53">
    <tr>
        <td width="25%"><strong>U.N.R.W.A.</strong><br><small>#{{ $reference }}</small></td>
        <td width="50%" align="center"><strong style="font-size:13pt">{{ $title }}</strong></td>
        <td width="25%" align="center">
            @if($logoSize)
                <img src="{{ '@'.$data['logo'] }}" width="{{ $logoSize[0] }}" height="{{ $logoSize[1] }}">
            @else
                <small>{{ $data['site_name'] }}</small>
            @endif
        </td>
    </tr>
</table>
<table width="100%" cellpadding="6" bgcolor="#edf1f4">
    <tr>
        <td width="50%"><strong>{{ trans('general.assigned_date') }}</strong><br>{{ $data['check_out_date'] }}</td>
        <td width="50%"><strong>{{ trans('general.accepted_date') }}</strong><br>{{ $data['accepted_date'] }}</td>
    </tr>
</table>
<br>
<table width="100%" cellpadding="6" border="0.4">
    @foreach($sections as $heading => $fields)
        <tr><td colspan="2" bgcolor="#273f53" style="color:#ffffff"><strong>{{ $heading }}</strong></td></tr>
        @foreach($fields as [$label, $value])
            @if(filled($value))
                <tr>
                    <td width="28%" bgcolor="#edf1f4"><strong>{{ $label }}</strong></td>
                    <td width="72%">{{ $value }}</td>
                </tr>
            @endif
        @endforeach
    @endforeach
</table>
@if(!empty($data['copy']))
    <p style="color:#485c69;font-size:9pt">{{ trans('portal.agreement_copy') }}</p>
@endif
@if(filled($data['eula']))
    <h3 style="color:#273f53">{{ trans('portal.terms') }}</h3>
@endif
