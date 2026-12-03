<x-layouts.account :title="\App\Modules\Companies\CompanyCases::KINDS[$input['kind'] ?? 'profile_report']" focus-mode>
    <section class="panel account-panel company-form"><h2>{{ $site->name }}</h2>
        <p class="meta">Opisz sytuację i wskaż, co może sprawdzić moderator. Dane dokumentów tożsamości pozostaw w bezpiecznym kanale ustalonym z moderatorem.</p>
        <form class="account-form" method="post" action="{{ route('companies.report.save',$site->public_id) }}">@csrf
            <input type="hidden" name="kind" value="{{ $input['kind'] ?? 'profile_report' }}">
            @if(isset($input['review']))<input type="hidden" name="review" value="{{ $input['review'] }}">@endif
            <x-ui.field name="note" type="textarea" label="Informacja dla moderatora" minlength="15" maxlength="900" required />
            <div class="wizard-actions"><x-ui.button type="submit">Wyślij zgłoszenie</x-ui.button><a class="text-link" href="{{ \App\Modules\Companies\CompanyData::url($site) }}">Wróć do wizytówki</a></div>
        </form>
    </section>
</x-layouts.account>
