<x-layouts.account title="Obserwowane firmy">
    <section class="panel account-panel"><h2>Zapisane wizytówki</h2>
        @forelse($sites as $site)
            <article class="company-review-row"><h3><a href="{{ \App\Modules\Companies\CompanyData::url($site) }}">{{ $site->name }}</a></h3>
                <p class="meta">{{ $locations[$site->location_id] ?? '' }}</p>
                <form method="post" action="{{ route('companies.favorite',$site->public_id) }}">@csrf
                    <button class="text-link" name="action" value="remove">Usuń z ulubionych</button>
                </form>
            </article>
        @empty<p class="meta">Tutaj pojawią się zapisane firmy.</p><a class="text-link" href="{{ route('companies.index') }}">Przeglądaj katalog</a>@endforelse
        <x-ui.pagination :paginator="$sites" />
    </section>
</x-layouts.account>
