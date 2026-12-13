{{ $installation->name }}

{{ $heading }}

{{ $messageBody }}
@if($actionUrl)

{{ $code ? "Otwórz formularz" : "Otwórz w portalu" }} · {!! $actionUrl !!}
@if($code)Kod do wpisania w formularzu · {{ $code }}
@endif
@endif
