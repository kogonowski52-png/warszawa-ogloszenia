<x-layouts.public title="Wiadomości" :body-class="$thread ? 'message-thread-page' : ''" noindex>
    <div @class(['wrap page message-page','message-screen' => $thread])>
        <header class="message-page-head"><h1>Wiadomości</h1>
            <nav aria-label="Ustawienia rozmów" class="message-shortcuts">
                <a class="text-link" href="{{ route('messages.blocked') }}">Zablokowani</a>
                @if(auth()->user()->account_type === 'company')<a class="text-link" href="{{ route('messages.templates') }}">Szablony i statystyki</a>@endif
                <a class="text-link" href="{{ route('notifications.index') }}">Powiadomienia</a>
            </nav>
        </header>
        <div @class(['message-layout', 'with-thread' => $thread])>
            <aside class="panel message-inbox" aria-label="Lista rozmów" data-inbox-list>
                <form class="message-search" action="{{ route('messages.index') }}" method="get">
                    <label class="sr-only" for="inbox-query">Szukaj w rozmowach</label>
                    <input type="search" id="inbox-query" name="q" placeholder="Szukaj w rozmowach" value="{{ $filters['q'] ?? '' }}" minlength="3" maxlength="70">
                    <button class="btn primary" type="submit" aria-label="Szukaj w rozmowach"><x-ui.icon name="search" :size="18" /></button>
                    @if(isset($filters['filter']))<input type="hidden" name="filter" value="{{ $filters['filter'] }}">@endif
                </form>
                <nav class="message-filters" aria-label="Filtry rozmów">
                    @foreach(['active'=>'Skrzynka','unread'=>'Nieprzeczytane','important'=>'Ważne','archived'=>'Archiwum'] as $value=>$label)
                        <a href="{{ route('messages.index',array_replace(\Illuminate\Support\Arr::except($filters,['cursor']),['filter'=>$value])) }}" @if(($filters['filter'] ?? 'active') === $value) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
                <ul class="message-thread-list">
                    @forelse($threads as $item)
                        @php($currentOffer = $offers[$item->listing_id] ?? null)
                        <li>
                            <a class="message-row" href="{{ route('messages.show',['threadId'=>$item->public_id,...$filters]) }}" data-open-thread data-inbox-id="{{ $item->public_id }}" @if($thread?->public_id === $item->public_id) aria-current="page" @endif>
                                @if($currentOffer?->coverUrl())<img src="{{ $currentOffer->coverUrl() }}" width="48" height="48" alt="" decoding="async" loading="lazy">@else<span class="message-thumb"><x-ui.icon name="chat" /></span>@endif
                                <span class="message-row-main"><strong>{{ $item->peer_name }}</strong><span>{{ $currentOffer?->title ?? ($item->company_site_id ? $item->listing_title : 'Ogłoszenie niedostępne') }}</span>
                                    <span class="meta" data-inbox-preview>{{ $item->preview ?: ($item->last_position ? 'Zdjęcie' : 'Nowa rozmowa') }}</span></span>
                                <span class="message-row-meta"><small data-inbox-date>{{ \Carbon\CarbonImmutable::parse($item->inbox_activity)->setTimezone(config('portal.display_timezone'))->format('d.m') }}</small>
                                    @if($item->unread_count || $item->manual_unread)<span class="message-badge" aria-label="Nieprzeczytane wiadomości">{{ max($item->unread_count,1) }}</span>@endif
                                    @if($item->important)<span class="message-important"><x-ui.icon name="star" :size="14" /><span class="sr-only">Ważna rozmowa</span></span>@endif</span>
                            </a>
                        </li>
                    @empty
                        <li class="message-zero"><x-ui.icon name="chat" :size="28" /><strong>{{ isset($filters['q']) ? 'Brak pasujących rozmów' : 'Tutaj pojawią się rozmowy' }}</strong>
                            <p class="meta">{{ isset($filters['q']) ? 'Spróbuj zmienić frazę lub filtr.' : 'Otwórz ogłoszenie i wybierz „Napisz wiadomość”.' }}</p>
                            <a class="text-link" href="{{ route(isset($filters['q']) ? 'messages.index' : 'search') }}">{{ isset($filters['q']) ? 'Wróć do skrzynki' : 'Przeglądaj ogłoszenia' }}</a></li>
                    @endforelse
                </ul>
                @include('messages.cursor',['pages'=>$threads])
                @if(!$thread)
                    <div class="message-inbox-refresh" data-inbox-poll="{{ route($filters || request()->has('cursor') ? 'messages.badges' : 'messages.updates') }}"
                         data-delay="{{ \App\Modules\Messaging\CommunicationSettings::get('inbox_seconds') }}" data-backoff="{{ \App\Modules\Messaging\CommunicationSettings::get('backoff_seconds') }}">
                        <a class="text-link" href="{{ route('messages.index',$filters) }}">Odśwież listę</a><p class="meta" role="status" data-inbox-update></p>
                    </div>
                @endif
            </aside>
            @if($thread)
                @include('messages.thread')
            @else
                <section class="panel message-empty-thread" aria-label="Rozmowa"><span class="message-illustration"><x-ui.icon name="chat" :size="36" /></span>
                    <h2>Wybierz rozmowę</h2><p>Tu zobaczysz historię wiadomości i ogłoszenie, którego dotyczy rozmowa.</p></section>
            @endif
        </div>
    </div>
</x-layouts.public>
