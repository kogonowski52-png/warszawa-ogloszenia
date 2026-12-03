<x-layouts.account :title="'Zespół · '.$site->name" focus-mode>
    @include('business.nav')
    <section class="panel account-panel company-form"><div class="section-head"><div><h2>Zaproś pracownika</h2>
        <p class="meta">Pakiet {{ $plan['label'] }} · maksymalnie {{ $plan['rules']['members'] }} członków zespołu.</p></div></div>
        <form class="account-form" method="post" action="{{ route('business.team.invite',$site->public_id) }}">@csrf<input type="hidden" name="kind" value="team">
            <x-ui.field name="email" type="email" label="E-mail konta pracownika" required maxlength="254" />
            <label>Rola pracownika<select name="role" required>@foreach(\App\Modules\Companies\CompanyAccess::ROLES as $key=>[$label,$allowed])
                <option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label>
            @include('business.permissions',['selected'=>null])
            <x-ui.button type="submit">Wyślij zaproszenie</x-ui.button>
        </form>
    </section>
    <section class="panel account-panel"><h2>Członkowie zespołu</h2>
        @forelse($members as $person)
            <article class="company-review-row"><h3>{{ $person->name }}</h3>
                <p class="meta">{{ \App\Modules\Companies\CompanyAccess::ROLES[$person->role][0] }} · {{ $person->revoked_at ? 'Dostęp cofnięty' : 'Członek zespołu' }}</p>
                @unless($person->revoked_at)
                    <form class="account-form" method="post" action="{{ route('business.team.member',[$site->public_id,$person->public_id]) }}">@csrf
                        <label>Zmień rolę<select name="role">@foreach(\App\Modules\Companies\CompanyAccess::ROLES as $key=>[$label])
                            <option value="{{ $key }}" @selected($person->role===$key)>{{ $label }}</option>@endforeach</select></label>
                        @include('business.permissions',['selected'=>$person->capabilities===null?null:\App\Modules\Companies\CompanyData::decode($person->capabilities)])
                        <div class="wizard-actions"><button class="btn secondary" name="action" value="permissions">Zapisz dostęp</button>
                            <button class="text-link" name="action" value="remove">Cofnij dostęp</button></div>
                    </form>
                @endunless
            </article>
        @empty<p class="meta">Zespół nie ma jeszcze członków.</p>@endforelse
        <x-ui.pagination :paginator="$members" />
    </section>
    @include('business.invite-history',['invites'=>$invites])
</x-layouts.account>
