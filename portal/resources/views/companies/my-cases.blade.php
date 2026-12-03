<x-layouts.account title="Moje sprawy dotyczące firm" focus-mode>
    <section class="panel account-panel"><h2>Zgłoszenia i odwołania</h2>
        @forelse($rows as $item)<article class="company-review-row"><h3>{{ $item->name }}</h3>
            <p>{{ \App\Modules\Companies\CompanyCases::KINDS[$item->kind] }} · {{ \App\Modules\Companies\CompanyCases::STATES[$item->state] }}</p>
            @if($item->decision)<p class="company-text">{{ $item->decision }}</p>@endif
            @if($item->company_state==='published')<a class="text-link" href="{{ \App\Modules\Companies\CompanyData::url($item) }}">Otwórz wizytówkę</a>@endif
        </article>@empty<p class="meta">Tutaj pojawią się Twoje zgłoszenia.</p>@endforelse
        <x-ui.pagination :paginator="$rows" />
    </section>
</x-layouts.account>
