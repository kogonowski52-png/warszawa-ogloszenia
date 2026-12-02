<x-layouts.admin title="Użytkownicy">
    @php($statuses = ['active' => 'Aktywne', 'suspended' => 'Zawieszone', 'blocked' => 'Zablokowane', 'closed' => 'Zamknięte'])
    <dl class="stats user-stats">
        @foreach($statuses as $status => $label)<div><dt>{{ $label }}</dt><dd>{{ $counts[$status] ?? 0 }}</dd></div>@endforeach
    </dl>
    <section class="panel account-panel">
        <h2>Lista kont</h2>
        <form class="admin-filters" action="{{ route('admin.users.index') }}" method="get" aria-label="Filtry kont">
            <x-ui.field name="q" label="Szukaj" :value="$filters['q'] ?? ''" maxlength="80" :placeholder="$private ? 'Nazwa lub e-mail' : 'Nazwa'" />
            <div class="field"><label for="status">Status</label><select id="status" name="status"><option value="">Wszystkie</option>@foreach($statuses as $status => $label)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $label }}</option>@endforeach</select></div>
            <div class="field"><label for="type">Rodzaj konta</label><select id="type" name="type"><option value="">Wszystkie</option><option value="private" @selected(($filters['type'] ?? '') === 'private')>Prywatne</option><option value="company" @selected(($filters['type'] ?? '') === 'company')>Firmowe</option></select></div>
            <div class="field"><label for="verified">E-mail</label><select id="verified" name="verified"><option value="">Wszystkie</option><option value="yes" @selected(($filters['verified'] ?? '') === 'yes')>Potwierdzony</option><option value="no" @selected(($filters['verified'] ?? '') === 'no')>Niepotwierdzony</option></select></div>
            <div class="field"><label for="sort">Sortowanie</label><select id="sort" name="sort">
                @foreach(['new' => 'Najnowsze', 'old' => 'Najstarsze', 'name' => 'Nazwa A–Z'] as $value => $label)<option value="{{ $value }}" @selected(($filters['sort'] ?? 'new') === $value)>{{ $label }}</option>@endforeach
            </select></div>
            <x-ui.button type="submit">Zastosuj</x-ui.button>
        </form>
        @if($users->isEmpty())
            <x-ui.empty title="Brak pasujących kont" description="Zmień kryteria wyszukiwania." />
        @else
            <div class="table-scroll" tabindex="0" role="region" aria-label="Wyniki wyszukiwania kont">
                <table class="users-table">
                    <caption>Konta użytkowników</caption>
                    <thead><tr><th scope="col">Nazwa</th><th scope="col">Rodzaj</th><th scope="col">Status</th><th scope="col">Weryfikacja e-mail</th></tr></thead>
                    <tbody>
                        @foreach($users as $account)
                            <tr><th scope="row"><a class="text-link" href="{{ route('admin.users.show', $account->public_id) }}">{{ $account->name }}</a>
                            @if($private && $account->status !== 'closed' && ! $account->protected_account)<small>{{ $account->email }}</small>@endif</th>
                            <td>{{ $account->account_type === 'company' ? 'Firmowe' : 'Prywatne' }}</td>
                            <td><span class="status-tag" data-status="{{ $account->status }}">{{ $statuses[$account->status] }}</span></td>
                            <td>{{ $account->email_verified_at ? 'Potwierdzony' : 'Niepotwierdzony' }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $users->links('components.ui.pagination') }}
        @endif
    </section>
</x-layouts.admin>
