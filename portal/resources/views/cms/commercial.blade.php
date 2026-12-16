<x-layouts.public title="Artykuły sponsorowane" noindex>
<div class="wrap cms-page"><x-ui.breadcrumb label="Artykuły sponsorowane" :parents="['Reklamodawca'=>route('ads.index')]" />
    <header class="cms-masthead"><div><h1>Artykuły sponsorowane</h1><p>Zgłoszenia materiałów, decyzje redakcji i raport publikacji.</p></div></header>
    <div class="cms-admin-columns">
        <section class="panel cms-form" aria-label="Przygotuj brief">
            <h2>Nowy brief</h2><x-ui.form-feedback />
            @if($advertisers->isEmpty())<p>Dodaj zweryfikowaną wizytówkę i profil reklamodawcy, aby przesłać materiał.</p><a class="btn secondary" href="{{ route('ads.index') }}">Otwórz panel reklamodawcy</a>
            @else<form class="cms-form" method="post" action="{{ route('cms.commercial.create') }}">@csrf
                <label>Reklamodawca<select name="advertiser" required><option value="">Wybierz firmę</option>@foreach($advertisers as $advertiser)<option value="{{ $advertiser->id }}">{{ $advertiser->public_name }}</option>@endforeach</select></label>
                <label>Pakiet<select name="sku" required>@foreach($packages as $package)<option value="{{ $package->sku }}">{{ $package->name }} @if($package->state !== 'active') · oferta robocza @endif</option>@endforeach</select></label>
                <label>Tytuł materiału<input name="subject" required maxlength="140" value="{{ old('subject') }}"></label>
                <label>Treść i wskazówki<textarea name="body" required rows="6" maxlength="1800">{{ old('body') }}</textarea></label>
                <label>Preferowany termin<input name="preferred" type="datetime-local"></label>
                @include('cms.admin.offset',['name'=>'offset'])
                <x-ui.button type="submit">Zapisz brief</x-ui.button>
            </form>@endif
        </section>
        <section class="panel cms-form"><h2>Moje materiały</h2>
            <ul class="cms-records">@forelse($briefs as $brief)<li><a href="{{ route('cms.commercial.show',$brief->public_id) }}">{{ $brief->subject }}</a><small>{{ $brief->package_name }} · {{ \App\Modules\Advertising\SponsoredBriefs::STATES[$brief->state] }}</small></li>
                @empty<li>Brak briefów.</li>@endforelse</ul>{{ $briefs->links() }}</section>
    </div>
</div>
</x-layouts.public>
