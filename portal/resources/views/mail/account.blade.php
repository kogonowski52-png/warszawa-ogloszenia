<!doctype html>
<html lang="pl">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $heading }}</title></head>
<body style="margin:0;background:#f0f3f8;color:#14243c;font:16px/1.6 Arial,sans-serif;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="18"><tr><td align="center">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="24" style="max-width:560px;background:#fff;border-radius:12px;border:1px solid #dae1eb;"><tr><td>
        <img src="{{ rtrim(config('app.url'), '/') }}/{{ config('portal.logo_asset') }}" width="160" height="44" alt="{{ $installation->name }}" style="display:block;margin-bottom:24px;">
        <h1 style="font-size:25px;line-height:1.2;margin:0 0 16px;">{{ $heading }}</h1>
        <p style="white-space:pre-line">{{ $messageBody }}</p>
        @if($actionUrl)
            <p><a href="{{ $actionUrl }}" style="display:inline-block;background:#174cdc;color:#fff;padding:11px 16px;border-radius:6px;">{{ $code ? 'Otwórz formularz' : 'Otwórz w portalu' }}</a></p>
            @if($code)<p>Kod do wpisania w formularzu <strong style="overflow-wrap:anywhere;word-break:break-all;">{{ $code }}</strong></p>@endif
        @endif
        <p style="font-size:13px;color:#46566f;">Wiadomość systemowa · {{ $installation->name }}</p>
    </td></tr></table>
</td></tr></table>
</body></html>
