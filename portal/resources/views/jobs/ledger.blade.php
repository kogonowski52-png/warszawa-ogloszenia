@if($ledger->isEmpty())<p class="meta">Brak operacji w rejestrze.</p>@else
    <ul class="jobs-history">
        @foreach($ledger as $entry)<li><strong>{{ ['grant'=>'Przydział','reserve'=>'Rezerwacja','consume'=>'Wykorzystanie','release'=>'Zwolnienie','return'=>'Zwrot','correction'=>'Korekta'][$entry->kind] }}</strong> · {{ $entry->units }}
            <time>{{ substr($entry->created_at,0,16) }}</time>@if($entry->reason)<p>{{ $entry->reason }}</p>@endif</li>@endforeach
    </ul>
@endif
