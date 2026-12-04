<x-layouts.account :title="'Skrzynka firmowa · '.$site->name" focus-mode>
    @include('business.nav')
    <div @class(['company-editor-layout','company-shared-inbox','has-conversation'=>$record])>
        <section class="panel account-panel company-thread-list" aria-label="Zapytania klientów"><h2>Zapytania klientów</h2>
            <form method="get" action="{{ route('business.inbox',$site->public_id) }}" class="account-form">
                <label>Status<select name="status"><option value="">Wszystkie</option>@foreach($states as $key=>$name)
                    <option value="{{ $key }}" @selected(($filters['status']??'')===$key)>{{ $name }}</option>@endforeach</select></label>
                <label>Pracownik<select name="pracownik"><option value="">Wszyscy</option>
                    @foreach($people as $person)<option value="{{ $person->public_id }}" @selected(($filters['pracownik']??'')===$person->public_id)>{{ $person->name }}</option>@endforeach
                </select></label>
                <label>Usługa<select name="usluga"><option value="">Wszystkie</option>
                    @foreach($services as $id=>$name)<option value="{{ $id }}" @selected(($filters['usluga']??'')===$id)>{{ $name }}</option>@endforeach
                </select></label>
                <label class="operation-confirm"><input type="checkbox" name="wazna" value="1" @checked(!empty($filters['wazna']))> Tylko ważne</label>
                <x-ui.button type="submit" secondary>Filtruj rozmowy</x-ui.button>
            </form>
            @forelse($rows as $item)
                <article class="company-review-row"><h3><a href="{{ route('business.inbox.show',[$site->public_id,$item->public_id,...\Illuminate\Support\Arr::except($filters,['before'])]) }}">{{ $item->customer }}</a></h3>
                    <p class="meta">{{ $item->listing_title }} · {{ $states[$item->company_state] }}</p>
                    @if($item->unread_count)<p class="meta">Nieprzeczytane · {{ $item->unread_count }}</p>@endif
                    @if($item->assigned || $item->company_important)<p class="meta">{{ $item->assigned }} {{ $item->company_important ? '· Ważna' : '' }}</p>@endif
                </article>
            @empty<p class="meta">Brak rozmów dla wybranych filtrów.</p>@endforelse
            <x-ui.pagination :paginator="$rows" />
        </section>
        @if($record)
            <div class="company-profile-main">
                @if($canMessage)<section class="panel account-panel company-team-chat"
                    data-thread="{{ $record->public_id }}" data-poll="{{ isset($filters['before'])?'':route('business.inbox.poll',[$site->public_id,$record->public_id]) }}"
                    data-seen="{{ route('business.inbox.seen',[$site->public_id,$record->public_id]) }}"
                    data-delay="{{ \App\Modules\Messaging\CommunicationSettings::get('thread_seconds') }}"
                    data-backoff="{{ \App\Modules\Messaging\CommunicationSettings::get('backoff_seconds') }}"
                    data-cursor="{{ $history['messages'][array_key_last($history['messages'])]['position'] ?? 0 }}" data-seen-position="{{ $history['seen'] }}"
                    data-manual-unread="{{ (int)$history['forced'] }}" data-csrf="{{ csrf_token() }}">
                    <a class="text-link company-inbox-back" href="{{ route('business.inbox',$site->public_id) }}">Wróć do skrzynki firmowej</a>
                    <h2>{{ $record->listing_title }}</h2><p class="meta">{{ $states[$record->company_state] }}</p>
                    @if($jobId && in_array('job_offers',$capabilities,true))<a class="text-link" href="{{ route('jobs.business.offer',[$site->public_id,$jobId]) }}">Oferta do zlecenia</a>@endif
                    <div class="message-timeline company-timeline" tabindex="0" aria-label="Historia rozmowy firmowej" data-timeline>
                        @if($history['older'])<a class="text-link" href="{{ route('business.inbox.show',[$site->public_id,$record->public_id,'before'=>$history['messages'][0]['position']]) }}">Starsze wiadomości</a>@endif
                        @if(isset($filters['before']))<a class="text-link" href="{{ route('business.inbox.show',[$site->public_id,$record->public_id]) }}">Wróć do najnowszych</a>@endif
                        <ol class="message-bubbles" data-message-list>@foreach($history['messages'] as $message)
                            <li @class(['message-bubble','is-mine'=>$message['mine']]) data-position="{{ $message['position'] }}" data-mine="{{ (int)$message['mine'] }}">
                                @if($message['quote'])<blockquote>{{ $message['quote'] }}</blockquote>@endif
                                <p class="message-text" data-message-text>{{ $message['text'] }}</p>
                                @if($message['warn'])<p class="message-warning">Zachowaj ostrożność. Sprawdź odnośniki i chroń dane płatnicze.</p>@endif
                                <div class="message-photos">@foreach($message['attachments'] as $asset)
                                    @php($urls = \App\Modules\Companies\CompanyInbox::asset($site->public_id,$record->public_id,$asset['id']))
                                    <a href="{{ $urls['url'] }}"><img src="{{ $urls['thumb'] }}" width="120" height="82" loading="lazy" alt="Zdjęcie klienta"></a>
                                @endforeach</div>
                                <div class="message-bubble-meta"><time>{{ $message['time'] }}</time>@if($message['mine'])<span data-receipt>{{ $history['read'] >= $message['position'] ? 'Przeczytano' : 'Wysłano' }}</span>@endif</div>
                            </li>
                        @endforeach</ol>
                    </div>
                    <p role="status" class="message-feedback meta" data-chat-feedback></p>
                    @if($record->company_state!=='closed' && !isset($filters['before']))
                        <form class="account-form" method="post" action="{{ route('business.inbox.reply',[$site->public_id,$record->public_id]) }}" enctype="multipart/form-data" data-company-reply>@csrf
                            <input name="key" type="hidden" value="{{ old('key',(string)\Illuminate\Support\Str::uuid()) }}">
                            @if($templates->isNotEmpty())<label>Szablon odpowiedzi<select data-company-template><option value="">Wybierz szablon</option>
                                @foreach($templates as $template)<option value="{{ $template->body }}">{{ $template->name }}</option>@endforeach
                            </select></label>@endif
                            <x-ui.field name="body" type="textarea" label="Treść odpowiedzi" maxlength="3000" required />
                            @if($jobId)<label>Zdjęcia do wiadomości<input name="images[]" type="file" multiple accept="image/jpeg,image/png,image/webp"></label>@endif
                            <x-ui.button type="submit">Odpowiedz jako firma</x-ui.button>
                        </form>
                    @endif
                </section>@else
                    <section class="panel account-panel company-timeline"><a class="text-link company-inbox-back" href="{{ route('business.inbox',$site->public_id) }}">Wróć do skrzynki firmowej</a>
                        <h2>{{ $record->listing_title }}</h2><p class="meta">{{ $states[$record->company_state] }}</p></section>
                @endif
                @if($inquiries->isNotEmpty())<section class="panel account-panel"><h2>Zapytania o wycenę</h2>
                    <ul class="company-link-list">@foreach($inquiries as $inquiry)<li>{{ \App\Modules\Messaging\MessageViews::time($inquiry->created_at) }}
                        @if($inquiry->location_id)· {{ $places[$inquiry->location_id] ?? '' }}@endif
                        @if($inquiry->budget_grosze!==null)· {{ \App\Modules\Listings\ListingPrice::format($inquiry->budget_grosze) }}@endif
                        @if($inquiry->requested_on)· Preferowany termin {{ $inquiry->requested_on }}@endif
                    </li>@endforeach</ul>
                </section>@endif
                @if($canHandle)
                    <section class="panel account-panel"><h2>Obsługa zapytania</h2>
                        <form method="post" class="company-inline-form" action="{{ route('business.inbox.actions',[$site->public_id,$record->public_id]) }}">@csrf
                            <label>Osoba przypisana<select name="assignee"><option value="">Bez przydziału</option>
                                @foreach($people as $person)<option value="{{ $person->public_id }}" @selected($record->company_assignee_id === $person->id)>{{ $person->name }}</option>@endforeach
                            </select></label><button name="action" value="assign" class="btn secondary">Przydziel</button>
                            <label>Status obsługi<select name="state">@foreach($states as $key=>$label)<option value="{{ $key }}" @selected($record->company_state===$key)>{{ $label }}</option>@endforeach</select></label>
                            <button name="action" value="status" class="btn secondary">Zapisz status</button>
                            <button name="action" value="important" class="btn secondary">{{ $record->company_important ? 'Cofnij oznaczenie ważna' : 'Oznacz jako ważną' }}</button>
                        </form>
                        @if($assignments->isNotEmpty())
                            <details class="company-evidence"><summary>Historia przydziałów</summary><ul class="company-link-list">
                                @foreach($assignments as $assignment)
                                    <li>{{ \App\Modules\Messaging\MessageViews::time($assignment->created_at) }} · {{ $assignment->operator ?? 'Usunięte konto' }} · {{ $assignment->assignee ? 'Przydzielono · '.$assignment->assignee : 'Cofnięto przydział' }}</li>
                                @endforeach
                            </ul></details>
                        @endif
                    </section>
                    <section class="panel account-panel"><h2>Notatki zespołu</h2>
                        @foreach($notes as $note)<blockquote class="company-answer"><span class="meta">{{ $note->name }} · {{ \App\Modules\Messaging\MessageViews::time($note->created_at) }}</span><p class="company-text">{{ $note->body }}</p></blockquote>@endforeach
                        <form method="post" class="account-form" action="{{ route('business.inbox.actions',[$site->public_id,$record->public_id]) }}">@csrf
                            <x-ui.field name="note" type="textarea" label="Wewnętrzna notatka" maxlength="1000" required />
                            <button name="action" value="note" class="btn secondary">Dodaj notatkę</button>
                        </form>
                    </section>
                @endif
            </div>
        @else<div class="panel account-panel company-empty"><h2>Wybierz rozmowę</h2><p class="meta">Tutaj znajdziesz pytania klientów, historię wiadomości i przydziały zespołu.</p></div>@endif
    </div>
    @if($canMessage && $canHandle)
        <details class="panel account-panel company-evidence">
            <summary>Szablony odpowiedzi firmy</summary>
            <form method="post" class="account-form" action="{{ route('business.inbox.template',$site->public_id) }}">@csrf
                <input type="hidden" name="action" value="save">
                <x-ui.field name="name" id="company-template-name" label="Nazwa szablonu" maxlength="60" required />
                <x-ui.field name="body" id="company-template-body" type="textarea" label="Treść szablonu" maxlength="1000" required />
                <x-ui.button type="submit" secondary>Zapisz szablon</x-ui.button>
            </form>
            @foreach($templates as $template)
                <form method="post" class="notice-row" action="{{ route('business.inbox.template',$site->public_id) }}">@csrf
                    <input type="hidden" name="action" value="remove"><input type="hidden" name="name" value="{{ $template->name }}">
                    <span>{{ $template->name }}</span>
                    <button class="text-link" type="submit" aria-label="Usuń szablon {{ $template->name }}">Usuń szablon</button>
                </form>
            @endforeach
        </details>
    @endif
</x-layouts.account>
