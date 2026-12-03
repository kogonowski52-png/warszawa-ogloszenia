<x-layouts.admin title="Komunikaty portalu">
    @include('admin.communications.links')
    <div class="catalog-admin-columns">
        <section class="panel account-panel"><h2>Ostatnie komunikaty</h2>
            @forelse($items as $item)<div class="notice-row"><strong>{{ $item->title }}</strong><a class="btn secondary" href="{{ route('admin.communications.announcements',['podglad'=>$item->public_id]) }}">Podgląd</a></div>
            @empty<p class="meta">Brak komunikatów.</p>@endforelse
            <x-ui.pagination :paginator="$items" />
        </section>
        <section class="panel account-panel"><h2>{{ $preview ? 'Podgląd komunikatu' : 'Nowy komunikat' }}</h2>
            @if($preview)
                <h3>{{ $preview->title }}</h3><p>{{ $preview->body }}</p><p>Odbiorcy z podglądu · {{ $preview->audience_count }}. Przetworzone · {{ $preview->processed }}.</p>
                <p class="meta">Grupa · {{ ['user'=>'Jedno konto','verified'=>'Zweryfikowane adresy','company'=>'Konta firmowe','private'=>'Konta prywatne'][$preview->audience] }}</p>
                @if($preview->state !== 'cancelled')
                    <form method="post" action="{{ route('admin.communications.dispatch',$preview->public_id) }}" class="account-form">@csrf
                        <label class="operation-confirm"><input type="checkbox" name="confirm" value="1" required> Potwierdzam operację dla tej grupy</label>
                        <div class="wizard-actions">
                            @if($preview->state === 'draft' && $preview->audience_count)<button class="btn primary" type="submit" name="action" value="start">Rozpocznij wysyłkę</button>@endif
                            <button class="btn secondary" type="submit" name="action" value="cancel">Zatrzymaj wysyłkę</button>
                        </div>
                    </form>
                @else<p class="meta">Wysyłka została zatrzymana.</p>@endif
                <a class="text-link" href="{{ route('admin.communications.announcements') }}">Nowy komunikat</a>
            @else
                <form method="post" action="{{ route('admin.communications.draft') }}" class="account-form">@csrf
                    <x-ui.field name="title" id="announcement-title" label="Tytuł" maxlength="140" required />
                    <x-ui.field name="body" id="announcement-body" label="Treść" type="textarea" maxlength="1600" required />
                    <label>Rodzaj<select name="kind"><option value="notice">Komunikat portalu</option><option value="technical">Techniczny</option><option value="maintenance">Planowana przerwa</option><option value="security">Bezpieczeństwo</option></select></label>
                    <label>Odbiorcy<select name="audience"><option value="user">Jedno konto</option><option value="verified">Wszystkie zweryfikowane konta</option><option value="company">Konta firmowe</option><option value="private">Konta prywatne</option></select></label>
                    <x-ui.field name="target" id="announcement-target" label="Publiczny identyfikator konta dla jednego odbiorcy" maxlength="26" />
                    <x-ui.button type="submit">Przygotuj podgląd grupy</x-ui.button>
                </form>
            @endif
        </section>
    </div>
</x-layouts.admin>
