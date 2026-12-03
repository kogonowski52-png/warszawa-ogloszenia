<x-layouts.admin :title="($data['name'] ?? $site->name) ?: 'Szkic wizytówki'">
    @include('admin.companies.nav')
    <div class="company-admin-grid">
        <section class="panel account-panel">
            <h2>Treść do oceny</h2>
            <p class="meta">Wersja {{ $site->draft_version }} · {{ ['draft'=>'Szkic','published'=>'Opublikowana','suspended'=>'Zawieszona'][$site->state] }}</p>
            <dl class="company-facts">
                @can('companies.verify')
                    <div><dt>Nazwa rejestrowa</dt><dd>{{ $registry['name'] ?? 'Brak' }}</dd></div>
                    <div><dt>NIP</dt><dd>{{ $site->nip }}</dd></div>
                @endcan
                <div><dt>Kategoria</dt><dd>{{ $categories[$data['category_id'] ?? 0] ?? 'Brak' }}</dd></div>
                <div><dt>Lokalizacja</dt><dd>{{ $locations[$data['location_id'] ?? 0] ?? 'Brak' }}</dd></div>
                @foreach(['tagline'=>'Hasło', 'description'=>'Opis','phone'=>'Telefon','email'=>'E-mail','website'=>'Strona WWW'] as $key=>$label)
                    @if(!empty($data[$key]))<div><dt>{{ $label }}</dt><dd class="company-preline">{{ $data[$key] }}</dd></div>@endif
                @endforeach
            </dl>
            @if($photos->isNotEmpty())
                <div class="company-gallery">
                    @foreach($photos as $photo)
                        <a href="{{ route('admin.companies.image', [$site->public_id,$photo->public_id,'podglad']) }}">
                            <img loading="lazy" src="{{ route('admin.companies.image', [$site->public_id,$photo->public_id,'miniatura']) }}" alt="Zdjęcie do moderacji {{ $loop->iteration }}">
                        </a>
                    @endforeach
                </div>
            @endif
            @if($entries->isNotEmpty())<h3>Usługi, cennik, realizacje i oddziały</h3>
                @foreach($entries as $entry)
                    <details class="company-evidence"><summary>{{ \App\Modules\Companies\CompanyEntries::KINDS[$entry->kind][0] ?? $entry->kind }} · {{ $entry->title }}</summary>
                        <pre>{{ json_encode(\App\Modules\Companies\CompanyData::decode($entry->draft_data), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre></details>
                @endforeach
            @endif
            @if($site->state === 'published')<p><a class="text-link" href="{{ \App\Modules\Companies\CompanyData::url($site) }}">Otwórz publiczną wersję</a></p>@endif
        </section>
        <section class="panel account-panel">
            <h2>Decyzja o publikacji</h2>
            <form method="post" class="account-form" action="{{ route('admin.companies.moderate', $site->public_id) }}">
                @csrf
                <input type="hidden" name="version" value="{{ $site->draft_version }}">
                <label>Decyzja <select name="action">
                    @if($site->submission === 'pending')<option value="approve">Opublikuj zgłoszoną wersję</option><option value="changes">Poproś o zmiany</option>@endif
                    @if($site->state === 'published')<option value="suspend">Zawieś wizytówkę</option>@endif
                    @if($site->state === 'suspended')<option value="restore">Przywróć poprzednią publikację</option>@endif
                </select></label>
                <label>Uzasadnienie <textarea name="reason" minlength="5" maxlength="600" required>{{ old('reason') }}</textarea></label>
                <button class="btn primary">Zapisz decyzję</button>
            </form>
            <h3>Pakiet {{ $plan['label'] }}</h3>
            @can('companies.grants')
                <form method="post" class="account-form" action="{{ route('admin.companies.grant', $site->public_id) }}">
                    @csrf
                    <label>Pakiet <select name="tier">@foreach($tiers as $code=>$label)<option value="{{ $code }}">{{ $label }}</option>@endforeach</select></label>
                    <label>Liczba dni <input type="number" name="days" min="1" max="365" value="30" required></label>
                    <label>Powód przyznania <textarea name="reason" minlength="8" maxlength="400" required></textarea></label>
                    <button class="btn secondary">Przyznaj pakiet</button>
                </form>
            @endcan
            @foreach($grants as $grant)
                <p class="meta">{{ $tiers[$grant->tier] ?? $grant->tier }} · do {{ $grant->ends_at }} UTC @if($grant->revoked_at) · Cofnięty @endif · {{ $grant->reason }}</p>
            @endforeach
        </section>
    </div>
    <section class="panel account-panel">
        <h2>Historia zmian</h2>
        @forelse($history as $event)
            <details class="company-evidence"><summary>{{ $event->created_at }} UTC · {{ $event->name ?? 'Usunięte konto' }} · {{ $event->action }}</summary><pre>{{ $event->detail }}</pre></details>
        @empty <p>Brak zapisanych zmian.</p> @endforelse
        <x-ui.pagination :paginator="$history" />
    </section>
</x-layouts.admin>
