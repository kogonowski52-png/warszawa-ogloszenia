{{ $heading }}

@foreach($contents as $paragraph)
{{ $paragraph }}

@endforeach
@if($preferences)
Preferencje newslettera {{ $preferences }}
Zrezygnuj z newslettera {{ $cancel }}
@endif
