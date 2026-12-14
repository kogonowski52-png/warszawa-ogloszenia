<x-layouts.admin title="Publikacje bez konta">
    <dl class="stats">
        <div><dt>Potwierdzenia e-mail w 24 godziny</dt><dd>{{ $stats['open.verify'] ?? 0 }}</dd></div>
        <div><dt>Publikacje ogłoszeń w 24 godziny</dt><dd>{{ $stats['listing.publish'] ?? 0 }}</dd></div>
        <div><dt>Przypisania do konta w 24 godziny</dt><dd>{{ $stats['claim.completed'] ?? 0 }}</dd></div>
    </dl>
    <section class="panel account-panel">
        <h2>Ustawienia gości</h2>
        <form class="account-form" method="post" action="{{ route('admin.guests.save') }}">
            @csrf
            <div class="input-grid">
                @foreach(['listings'=>'Dodawanie ogłoszeń','requests'=>'Dodawanie zleceń','contact'=>'Nowe rozmowy','payments'=>'Zakupy w trybach testowych','captcha'=>'Turnstile w formularzach publicznych'] as $name => $label)
                    <label class="operation-confirm"><input type="hidden" name="{{ $name }}" value="0">
                        <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name,$options[$name]))> {{ $label }}</label>
                @endforeach
            </div>
            <p class="meta">Weryfikacja adresu e-mail i moderacja publikacji są obowiązkowe.</p>
            <div class="input-grid">
                @foreach(['daily'=>['Publikacje na dobę',1,50], 'monthly'=>['Publikacje przez 30 dni',1,500],
                    'drafts'=>['Szkice na adres',1,30], 'images'=>['Zdjęcia na publikację',1,20], 'link_minutes'=>['Ważność linku w minutach',5,120],
                    'draft_hours'=>['Retencja szkiców w godzinach',12,168], 'technical_days'=>['Retencja historii dostępu w dniach',7,90],
                    'mail_per_hour'=>['Próby wysłania na adres na godzinę',3,24]] as $name => [$label,$min,$max])
                    <x-ui.field :name="$name" :label="$label" type="number" :value="$options[$name]" :min="$min" :max="$max" required />
                @endforeach
            </div>
            <label class="jobs-field">Kategorie dostępne bez konta
                <select name="categories[]" multiple size="8">
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected(in_array((string)$category->id,array_map('strval',old('categories',$options['categories'])),true))>{{ $category->name }}</option>
                    @endforeach
                </select>
            </label>
            <p class="meta">Pusty wybór dopuszcza wszystkie kategorie, w których działa odpowiedni formularz.</p>
            <x-ui.button type="submit">Zapisz ustawienia</x-ui.button>
        </form>
    </section>
    <section class="panel account-panel">
        <nav class="wizard-actions" aria-label="Publikacje gości">
            @foreach(['listings'=>'Ogłoszenia','requests'=>'Zlecenia','drafts'=>'Niepotwierdzone ogłoszenia','request-drafts'=>'Niepotwierdzone zlecenia','audit'=>'Historia dostępu i przypisań'] as $key => $label)
                <a class="text-link" href="{{ route('admin.guests.index',['tab'=>$key]) }}" @if($tab === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
            @can('users.registration-risk')<a class="text-link" href="{{ route('admin.operations', ['source' => 'registration-risk']) }}">Sygnały nadużyć</a>@endcan
            @can('messages.moderate')<a class="text-link" href="{{ route('admin.guests.reports') }}">Zgłoszone rozmowy</a>@endcan
        </nav>
        <ul class="admin-rows">
            @forelse($rows as $row)
                <li>
                    @if($tab === 'audit')
                        {{ $row->action }} · {{ $row->scope }} · {{ $row->created_at }}
                    @elseif(in_array($tab, ['requests', 'request-drafts'], true))
                        @if($tab === 'requests' && $row->status !== 'draft' && auth()->user()->can('requests.moderate'))
                            <a href="{{ route('jobs.admin.show',$row->public_id) }}">{{ $row->title ?: $row->public_id }}</a>
                        @else
                            {{ $row->public_id }}
                        @endif
                        · {{ \App\Modules\ServiceRequests\RequestData::STATES[$row->status] }}
                    @else
                        @can('listings.manage')<a href="{{ route('admin.listings.show',$row->public_id) }}">{{ $row->title ?: $row->public_id }}</a>@else{{ $row->public_id }}@endcan
                        · {{ \App\Modules\Listings\Listing::STATUSES[$row->status] }}
                    @endif
                </li>
            @empty
                <li>Brak rekordów.</li>
            @endforelse
        </ul>
        {{ $rows->links() }}
    </section>
</x-layouts.admin>
