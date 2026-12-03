<section class="panel message-chat" aria-label="Aktywna rozmowa"
        data-thread="{{ $thread->public_id }}" data-poll="{{ $before ? '' : route('messages.poll',$thread->public_id) }}"
        data-seen="{{ route('messages.seen',$thread->public_id) }}" data-report="{{ route('messages.report.form',$thread->public_id) }}"
        data-delay="{{ $settings['thread_seconds'] }}" data-backoff="{{ $settings['backoff_seconds'] }}"
        data-cursor="{{ $history['messages'][array_key_last($history['messages'])]['position'] ?? 0 }}" data-seen-position="{{ $history['seen'] }}"
        data-manual-unread="{{ (int) $history['forced'] }}" data-csrf="{{ csrf_token() }}">
    <header class="message-chat-head">
        <a class="btn secondary thread-back" href="{{ route('messages.index',$filters) }}" aria-label="Wróć do skrzynki"><x-ui.icon name="back" /></a>
        <span class="message-avatar">{{ mb_substr($peer->name,0,1) }}</span>
        <div class="message-peer"><h2>{{ $peer->name }}</h2>
            @if($peer->is_public && $peer->status === 'active' && $peer->email_verified_at)<a class="text-link" href="{{ route('profile.public',$peer->public_id) }}">Profil rozmówcy</a>@endif
            @if($thread->muted)<p class="meta">Wyciszona</p>@endif
        </div>
        <details class="message-actions">
            <summary class="btn secondary"><x-ui.icon name="sliders" :size="17" /> <span>Opcje rozmowy</span></summary>
            <div class="panel message-action-menu">
                @foreach([
                    $thread->important ? 'unimportant' : 'important' => $thread->important ? 'Usuń oznaczenie ważna' : 'Oznacz jako ważną',
                    $thread->muted ? 'unmute' : 'mute' => $thread->muted ? 'Wyłącz wyciszenie' : 'Wycisz rozmowę',
                    $thread->archived_at ? 'restore' : 'archive' => $thread->archived_at ? 'Przenieś do skrzynki' : 'Archiwizuj rozmowę',
                    'unread' => 'Oznacz jako nieprzeczytaną',
                    $blockedByMe ? 'unblock' : 'block' => $blockedByMe ? 'Odblokuj rozmówcę' : 'Zablokuj rozmówcę',
                ] as $action=>$label)
                    <form method="post" action="{{ route('messages.settings',$thread->public_id) }}">@csrf
                        <button type="submit" name="action" value="{{ $action }}">{{ $label }}</button></form>
                @endforeach
                <a href="{{ route('messages.report.form',$thread->public_id) }}">Zgłoś nadużycie</a>
            </div>
        </details>
    </header>
    <details class="message-offer-mobile"><summary>{{ $thread->company_site_id ? 'Firma w rozmowie' : 'Ogłoszenie w rozmowie' }}</summary>@include('messages.offer')</details>
    <div class="message-timeline" data-timeline tabindex="0" aria-label="Historia wiadomości">
        <x-ui.form-feedback />
        @if($history['older'])
            <p class="message-history-link"><a class="text-link" href="{{ route('messages.show',['threadId'=>$thread->public_id,'before'=>$history['messages'][0]['position'],...$filters]) }}">Starsze wiadomości</a></p>
        @endif
        @if($before)<p class="message-history-link"><a class="text-link" href="{{ route('messages.show',['threadId'=>$thread->public_id,...$filters]) }}">Wróć do najnowszych wiadomości</a></p>@endif
        @if(!$history['messages'])<p class="message-history-empty" data-empty-thread>Rozpocznij rozmowę wiadomością lub zdjęciem.</p>@endif
        <ol class="message-bubbles" data-message-list>
            @foreach($history['messages'] as $message)
                <li @class(['message-bubble','is-mine'=>$message['mine']]) data-position="{{ $message['position'] }}" data-mine="{{ (int) $message['mine'] }}">
                    @if($message['quote'])<blockquote>{{ $message['quote'] }}</blockquote>@endif
                    @if($message['warn'])<p class="message-warning"><strong>Zachowaj ostrożność.</strong> Nie udostępniaj danych karty ani kodów i sprawdź adres strony.</p>@endif
                    @if($message['text'] !== '')<p class="message-text" data-message-text>{{ $message['text'] }}</p>@endif
                    @if($message['attachments'])<div class="message-photos">
                        @foreach($message['attachments'] as $image)
                            <div><a href="{{ $image['url'] }}" aria-label="Powiększ zdjęcie"><img src="{{ $image['thumb'] }}" alt="Zdjęcie w wiadomości" width="120" height="82" loading="lazy"></a>
                                <a class="text-link" href="{{ $image['download'] }}">Pobierz</a></div>
                        @endforeach
                    </div>@endif
                    <div class="message-bubble-meta"><time>{{ $message['time'] }}</time>@if($message['mine'])<span data-receipt>{{ $history['read'] >= $message['position'] ? 'Przeczytano' : 'Wysłano' }}</span>@endif</div>
                    <div class="message-bubble-actions">
                        @if($canSend && !$before)<button type="button" data-reply>Odpowiedz</button>@endif
                        @if($message['text'] !== '')<button type="button" data-copy>Kopiuj</button>@endif
                        @if(!$message['mine'])<a href="{{ route('messages.report.form',['threadId'=>$thread->public_id,'position'=>$message['position']]) }}">Zgłoś wiadomość</a>@endif
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
    <div class="message-composer" data-composer>
        <p class="message-feedback meta" role="status" data-chat-feedback></p>
        @if(!$canSend)
            <p class="message-warning">Wysyłanie w tej rozmowie jest niedostępne.</p>
        @elseif(!$before)
            <form method="post" action="{{ route('messages.send',$thread->public_id) }}" data-send-form
                    data-upload="{{ route('messages.upload',$thread->public_id) }}" data-discard="{{ route('messages.discard',[$thread->public_id,'FILEID']) }}"
                    data-max-files="{{ $settings['files_per_message'] }}" data-max-kib="{{ $settings['image_kib'] }}">
                @csrf
                <input type="hidden" name="key" value="{{ $sendKey }}">
                <input type="hidden" name="reply" value="">
                <div class="message-reply" data-reply-preview hidden><p data-reply-text></p><button class="text-link" type="button" data-reply-cancel>Anuluj cytat</button></div>
                <div class="message-drafts" data-drafts>
                    @foreach($pending as $image)
                        <div class="message-draft"><img src="{{ $image['thumb'] }}" width="60" height="52" alt="Zdjęcie do wysłania">
                            <input type="hidden" name="attachments[]" value="{{ $image['id'] }}"><button class="text-link" type="button" data-remove-upload="{{ $image['id'] }}">Usuń zdjęcie</button></div>
                    @endforeach
                </div>
                @if($templates->isNotEmpty())<label class="message-template-label" for="message-template">Szybka odpowiedź
                    <select id="message-template" data-quick-message><option value="">Wybierz szablon</option>@foreach($templates as $template)<option value="{{ $template->body }}">{{ $template->name }}</option>@endforeach</select></label>@endif
                <label class="sr-only" for="message-body">Treść wiadomości</label>
                <textarea class="message-input" id="message-body" name="body" rows="2" maxlength="3000" placeholder="Napisz wiadomość…"></textarea>
                <div class="message-send-tools">
                    <label class="btn secondary message-attach" for="message-image"><x-ui.icon name="clip" :size="18" /> Dodaj zdjęcia</label>
                    <input class="sr-only" type="file" id="message-image" accept="image/jpeg,image/png,image/webp" multiple data-image-picker>
                    <x-ui.button type="submit"><x-ui.icon name="arrow" :size="17" /> Wyślij</x-ui.button>
                </div>
            </form>
        @endif
        <noscript><form method="post" action="{{ route('messages.seen',$thread->public_id) }}">@csrf
            <input type="hidden" name="position" value="{{ $history['messages'][array_key_last($history['messages'])]['position'] ?? 0 }}">
            <x-ui.button type="submit" secondary>Oznacz jako przeczytane</x-ui.button></form></noscript>
    </div>
</section>
<aside class="panel message-offer" aria-label="Kontekst ogłoszenia">
    <h2>Ogłoszenie</h2>@include('messages.offer')
    <p class="message-safety"><x-ui.icon name="shield" :size="18" /> Chroń dane logowania i karty. Sprawdzaj adresy stron przed płatnością.</p>
</aside>
