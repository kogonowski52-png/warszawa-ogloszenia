<p class="meta">
    @if($summary['basis'] === 'daily' && $summary['updated_at'])
        Agregaty dzienne · zaktualizowano {{ \Illuminate\Support\Carbon::parse($summary['updated_at'])->setTimezone('Europe/Warsaw')->format('d.m.Y H:i') }}
    @else
        Raport z rejestru źródłowego · agregaty wymagają przeliczenia dla tego okresu
    @endif
</p>
