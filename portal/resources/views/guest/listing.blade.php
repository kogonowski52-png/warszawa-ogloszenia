<x-layouts.account title="Zarządzaj ogłoszeniem" focus-mode>
    @php($data = $listing->working())
    <section class="panel account-panel">
        <header class="jobs-section-head">
            <h2>{{ ($data['title'] ?? null) ?: 'Nowe ogłoszenie' }}</h2>
            <span class="status-tag">{{ \App\Modules\Listings\Listing::STATUSES[$listing->status] }}</span>
        </header>
        @if($listing->decision_reason)<p>{{ $listing->decision_reason }}</p>@endif
        @if($listing->status === 'awaiting_moderation')<p>Twoje ogłoszenie oczekuje na zatwierdzenie.</p>@endif
        @if(in_array($listing->status, \App\Modules\Listings\Listing::ACTIVE, true))
            <p>Twoje ogłoszenie zostało opublikowane.</p>
            <x-ui.button :href="$listing->url()">Otwórz publiczne ogłoszenie</x-ui.button>
        @elseif(! empty($data['description']))
            <p class="description">{{ $data['description'] }}</p>
        @endif
        <div class="wizard-actions">
            @if(in_array($listing->status, \App\Modules\Listings\Listing::EDITABLE, true))
                <x-ui.button :href="route('guest.listing.wizard', [$listing->public_id, $verified ? 1 : $listing->progress])" secondary>{{ $verified ? 'Edytuj ogłoszenie' : 'Kontynuuj szkic' }}</x-ui.button>
            @endif
            @if($verified)
                <a class="text-link" href="{{ route('guest.listing.statistics', $listing->public_id) }}">Statystyki</a>
            @endif
        </div>
        @if(! $verified)
            <h3>Potwierdź swój adres e-mail</h3>
            @if($listing->progress === 9)
                <p>Otrzymasz bezpieczny link do zarządzania ogłoszeniem.</p>
                <form method="post" action="{{ route('guest.listing.link', $listing->public_id) }}">@csrf
                    <x-ui.button type="submit">Wyślij link potwierdzający</x-ui.button>
                </form>
            @else
                <p>Uzupełnij szkic, aby wysłać link potwierdzający.</p>
            @endif
            <details class="wizard-option">
                <summary>Popraw adres e-mail</summary>
                <form class="account-form" method="post" action="{{ route('guest.listing.email', $listing->public_id) }}">
                    @csrf
                    <x-ui.field name="email" label="Poprawny adres e-mail" type="email" autocomplete="email" required maxlength="254" />
                    <x-ui.button type="submit" secondary>Zapisz adres</x-ui.button>
                </form>
            </details>
        @else
            @if($listing->progress === 9 && in_array($listing->status, ['draft', 'needs_changes', 'rejected', 'awaiting_payment'], true))
                <form class="wizard-actions" method="post" action="{{ route('guest.listing.submit', $listing->public_id) }}">
                    @csrf
                    <input type="hidden" name="version" value="{{ $listing->edit_version }}">
                    <x-ui.button type="submit">Przekaż do moderacji</x-ui.button>
                </form>
            @endif
            <div class="wizard-actions">
                @foreach(\App\Modules\Listings\ListingLifecycle::actions($listing) as $action)
                    @if(in_array($action, ['publish', 'withdraw', 'pause', 'resume', 'complete', 'renew', 'archive', 'delete'], true))
                        <form method="post" action="{{ route('guest.listing.act', $listing->public_id) }}">
                            @csrf
                            <x-ui.button name="action" :value="$action" type="submit" :secondary="$action !== 'publish'">{{ $action === 'complete' ? 'Oznacz jako sprzedane' : \App\Modules\Listings\ListingLifecycle::OWNER_ACTIONS[$action] }}</x-ui.button>
                        </form>
                    @endif
                @endforeach
            </div>
        @endif
    </section>
    @if($events->isNotEmpty())
        <section class="panel account-panel">
            <h2>Historia statusów</h2>
            <ul class="check-list">
                @foreach($events as $event)
                    <li>{{ \App\Modules\Listings\Listing::STATUSES[$event->new_status] }} · {{ \Illuminate\Support\Carbon::parse($event->created_at, 'UTC')->setTimezone(config('portal.display_timezone'))->format('d.m.Y H:i') }}</li>
                @endforeach
            </ul>
        </section>
    @endif
    @if($threads?->isNotEmpty())
        <section class="panel account-panel">
            <h2>Wiadomości o ogłoszeniu</h2>
            <ul class="check-list">
                @foreach($threads as $thread)
                    <li><a class="text-link" href="{{ route('guest.conversation.show', $thread->public_id) }}">
                        Otwórz rozmowę · {{ \Illuminate\Support\Carbon::parse($thread->updated_at, 'UTC')->setTimezone(config('portal.display_timezone'))->format('d.m.Y H:i') }}
                    </a></li>
                @endforeach
            </ul>
            {{ $threads->links() }}
        </section>
    @endif
    @if($products->isNotEmpty() || $orders?->isNotEmpty())
        <section class="panel account-panel">
            <h2>Publikacja, promocje i rozliczenia</h2>
            @if($products->isNotEmpty())
                <div class="wizard-actions">
                    @foreach($products as $product)
                        <x-ui.button :href="route('guest.finance.quote', [$listing->public_id, $product->sku])" secondary>{{ $product->name }}</x-ui.button>
                    @endforeach
                </div>
            @endif
            @if($orders?->isNotEmpty())
                <ul class="finance-list">
                    @foreach($orders as $order)
                        <li><a class="text-link" href="{{ route('guest.finance.order', $order->public_id) }}">{{ $order->number }}</a>
                            · {{ \App\Modules\Finance\ShopController::STATES[$order->status] }}
                            · {{ \App\Modules\Finance\Finance::zl($order->gross) }}</li>
                    @endforeach
                </ul>
                {{ $orders->links() }}
            @endif
        </section>
    @endif
    <div class="wizard-actions">
        <a class="text-link" href="{{ route('guest.index') }}">Moje publikacje bez konta</a>
        <a class="text-link" href="{{ route('support.index') }}">Pomoc</a>
        @if($verified)
            <form method="post" action="{{ route('guest.end') }}">@csrf <x-ui.button secondary type="submit">Zakończ dostęp</x-ui.button></form>
        @endif
    </div>
</x-layouts.account>
