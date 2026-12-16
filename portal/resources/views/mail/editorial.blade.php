<!doctype html>
<html lang="pl"><meta charset="utf-8"><title>{{ $heading }}</title>
<body style="margin:0;background:{{ $template==='plain' ? '#fff' : '#f4f6f9' }};color:#10233f;font:16px/1.6 sans-serif">
    <main style="max-width:640px;margin:auto;background:#fff;padding:24px">
        @unless($template==='plain')<p style="color:#77490f;font-weight:bold">{{ config('app.name') }}</p>@endunless
        <h1>{{ $heading }}</h1>
        @foreach($contents as $paragraph)<p>{{ $paragraph }}</p>@endforeach
        @if($preferences)<p><a href="{{ $preferences }}">Preferencje newslettera</a> · <a href="{{ $cancel }}">Zrezygnuj z newslettera</a></p>@endif
    </main>
</body></html>
