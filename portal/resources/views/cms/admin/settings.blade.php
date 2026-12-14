<x-layouts.admin title="Ustawienia CMS">
    <div class="cms-admin-columns">
        <form class="panel cms-form" method="post" action="{{ route('admin.cms.settings.save') }}">@csrf
            <h2>Funkcje instalacji</h2>
            @foreach(['comments'=>'Komentarze z moderacją','newsletter'=>'Formularz newslettera','api'=>'API szkiców','import'=>'Import RSS i Atom'] as $name=>$title)
                <label>{{ $title }}<select name="{{ $name }}"><option value="0">Wyłączone</option><option value="1" @selected(!empty($settings[$name]))>Włączone</option></select></label>
            @endforeach
            @can('cms.legal')
                <label>Powiązanie zatwierdzonych dokumentów z rejestracją<select name="legal"><option value="0">Wyłączone</option><option value="1" @selected(!empty($settings['legal']))>Włączone</option></select></label>
            @endcan
            <x-ui.button type="submit">Zapisz ustawienia</x-ui.button>
        </form>
        <form class="panel cms-form" method="post" action="{{ route('admin.cms.settings.issue') }}">@csrf
            <h2>Token integracji</h2>
            <label>Nazwa integracji<input name="label" maxlength="85" required></label>
            <label>Identyfikator konta autora<input name="owner" maxlength="26" required></label>
            <label>Ważność w dniach<input type="number" name="days" min="1" max="90" value="30" required></label>
            <fieldset><legend>Uprawnienia</legend>
                @foreach(['draft.write'=>'Tworzenie i aktualizacja','draft.read'=>'Status szkicu','draft.submit'=>'Przekazanie do sprawdzenia','topics.read'=>'Odczyt tematów'] as $scope=>$label)
                    <label><span><input type="checkbox" name="scopes[]" value="{{ $scope }}"> {{ $label }}</span></label>
                @endforeach
            </fieldset>
            <x-ui.button type="submit">Wydaj token</x-ui.button>
        </form>
    </div>
    <section class="panel cms-form"><h2>Tokeny integracji</h2>
        <ul class="cms-records">@forelse($tokens as $token)<li><strong>{{ $token->label }}</strong>
            <small>{{ implode(', ',\App\Modules\Cms\Cms::decode($token->scopes)) }} · ważny do {{ \App\Modules\Advertising\Ads::warsaw($token->expires_at) }} · {{ $token->revoked_at ? 'unieważniony' : 'wydany' }}</small>
            @unless($token->revoked_at)<form method="post" action="{{ route('admin.cms.settings.revoke',$token->public_id) }}">@csrf
                <x-ui.button type="submit" secondary>Unieważnij token</x-ui.button></form>@endunless
        </li>@empty<li>Brak wydanych tokenów.</li>@endforelse</ul>{{ $tokens->links() }}
    </section>
</x-layouts.admin>
