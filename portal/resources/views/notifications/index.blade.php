<x-layouts.public title="Powiadomienia" noindex>
  <div class="wrap page notice-page">
    <header class="message-page-head"><h1>Powiadomienia</h1><a class="btn secondary" href="{{ route('notifications.preferences') }}"><x-ui.icon name="sliders" /> Ustawienia</a></header>
    <x-ui.form-feedback />
    <div class="panel notice-toolbar">
        <form action="{{ route('notifications.index') }}" method="get" class="notice-filters">
            <label>Stan<select name="stan">@foreach(['all'=>'Wszystkie','new'=>'Nieprzeczytane','archived'=>'Archiwum'] as $value=>$label)<option value="{{ $value }}" @selected($state === $value)>{{ $label }}</option>@endforeach</select></label>
            <label>Temat<select name="temat"><option value="">Wszystkie tematy</option>
                @foreach(\App\Modules\Notifications\NotificationPreferences::TOPICS+['security'=>'Bezpieczeństwo'] as $value=>$label)<option value="{{ $value }}" @selected(($filters['temat'] ?? '') === $value)>{{ $label }}</option>@endforeach
            </select></label><x-ui.button type="submit" secondary>Filtruj</x-ui.button>
        </form>
        <form action="{{ route('notifications.all') }}" method="post">@csrf <x-ui.button type="submit" secondary>Oznacz wszystkie jako przeczytane</x-ui.button></form>
    </div>
    @forelse($notices->getCollection()->groupBy(fn($notice) => \Carbon\CarbonImmutable::parse($notice->created_at)->setTimezone(config('portal.display_timezone'))->locale('pl')->isoFormat('D MMMM YYYY')) as $day=>$events)
        <section class="panel notice-group"><h2>{{ $day }}</h2>
            @foreach($events as $event)
                @php
                    $type = \App\Modules\Notifications\NotificationType::from($event->type);
                    $announcement = $announcements->get($event->reference);
                @endphp
                <article @class(['notice-row','notice-new'=>!$event->read_at])>
                    <span class="notice-icon"><x-ui.icon :name="$type->topic() === 'messages' ? 'chat' : ($type->topic() === 'security' ? 'shield' : 'bell')" /></span>
                    <div class="notice-row-copy"><h3>{{ $announcement?->title ?? $type->title() }}</h3>
                        @if(!$event->read_at)<span class="notice-new-label">Nowe</span>@endif
                        @if($announcement)<p>{{ $announcement->body }}</p>@elseif($event->label)<p class="meta">{{ $event->label }}</p>@endif
                    </div>
                    <div class="notice-row-actions">
                        <form method="post" action="{{ route('notifications.open',$event->public_id) }}">@csrf <x-ui.button type="submit" secondary>{{ $announcement ? 'Oznacz jako przeczytane' : 'Otwórz' }}</x-ui.button></form>
                        <form method="post" action="{{ route('notifications.archive',$event->public_id) }}">@csrf
                            @if($event->archived_at)<input type="hidden" name="restore" value="1">@endif
                            <button class="text-link" type="submit">{{ $event->archived_at ? 'Przywróć' : 'Archiwizuj' }}</button></form>
                    </div>
                </article>
            @endforeach
        </section>
    @empty
        <x-ui.empty title="Brak powiadomień" description="Tu pojawią się aktualizacje dotyczące Twojego konta i ogłoszeń." />
    @endforelse
    @include('messages.cursor',['pages'=>$notices])
  </div>
</x-layouts.public>
