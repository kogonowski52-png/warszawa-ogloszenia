<section class="panel ads-section">
    <h2>Briefy artykułów sponsorowanych</h2>
    <p>Redakcja może przygotować i ocenić brief. Sprzedaż oraz publikacja wymagają uruchomienia integracji CMS. Publikacja otrzyma oznaczenie Artykuł sponsorowany.</p>
    @forelse($rows as $item)
        <details class="ads-details">
            <summary>{{ $item->subject }} · {{ $item->public_name }} · {{ \App\Modules\Advertising\SponsoredBriefs::STATES[$item->state] }}</summary>
            <p>{{ $item->instructions }}</p>
            @if($item->planned_at)<p>Planowany termin {{ \App\Modules\Advertising\Ads::warsaw($item->planned_at) }}</p>@endif
            <form method="post" action="{{ route('admin.ads.mutate','sponsored') }}" class="account-form">@csrf
                <input type="hidden" name="id" value="{{ $item->public_id }}">
                <div class="ads-grid">
                    <label>Operacja<select name="state">@foreach(match($item->state) {
                        'draft','rejected'=>['commissioned'], 'commissioned'=>['review','rejected'],
                        'review'=>['approved','rejected'], default=>['review','rejected'],
                    } as $value)<option value="{{ $value }}">{{ \App\Modules\Advertising\SponsoredBriefs::STATES[$value] }}</option>@endforeach</select></label>
                    <label>Identyfikator konta redakcji<input name="editor" maxlength="26"></label>
                    <label>Identyfikator zatwierdzonego materiału<input name="creative" maxlength="26"></label>
                    <label>Planowany początek w czasie warszawskim<input name="planned_at" type="datetime-local"></label>
                    <label>Powód zmiany<input name="reason" minlength="4" maxlength="500" required></label>
                </div>
                <x-ui.button type="submit" secondary>Zapisz decyzję redakcji</x-ui.button>
            </form>
        </details>
    @empty<p>Nie przygotowano jeszcze briefów.</p>@endforelse
    {{ $rows->links('components.ui.pagination') }}
</section>

<section class="panel ads-section">
    <h2>Przygotuj brief</h2>
    @if($advertisers->isNotEmpty())
        <form method="post" action="{{ route('admin.ads.mutate','sponsored') }}" class="account-form">@csrf
            <label>Reklamodawca<select name="advertiser" required>@foreach($advertisers as $advertiser)
                <option value="{{ $advertiser->id }}">{{ $advertiser->public_name }}</option>@endforeach</select></label>
            <label>Temat<input name="subject" maxlength="140" required></label>
            <label>Zlecenie przygotowania treści<textarea name="instructions" maxlength="1800" rows="3" required></textarea></label>
            <label>Powód utworzenia<input name="reason" minlength="4" maxlength="500" required></label>
            <x-ui.button type="submit">Zapisz brief</x-ui.button>
        </form>
    @else<p>Utwórz profil reklamodawcy, aby przypisać brief.</p>@endif
</section>
