@if($grants->isEmpty())
    <p class="meta">Brak przydziałów dla firmy.</p>
@else
    <div class="jobs-table-wrap" tabindex="0" role="region" aria-label="Przydziały"><table class="jobs-table">
        <thead><tr><th scope="col">Uprawnienie</th><th scope="col">Dostępne</th><th scope="col">Zarezerwowane</th><th scope="col">Ważne do</th></tr></thead>
        <tbody>@foreach($grants as $grant)<tr><th scope="row">#{{ $grant->id }} · {{ $grant->kind==='contact' ? 'Kontakt' : 'Odpowiedź' }}</th><td>{{ $grant->available }} / {{ $grant->total }}</td><td>{{ $grant->reserved }}</td><td>{{ substr($grant->expires_at,0,10) }}</td></tr>@endforeach</tbody>
    </table></div>
@endif
