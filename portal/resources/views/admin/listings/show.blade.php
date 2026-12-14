<x-layouts.admin title="Moderacja ogłoszenia">
    <a class="text-link" href="{{ route('admin.listings.index',['status'=>'awaiting_moderation']) }}">Wróć do kolejki</a>
    <div class="moderation-layout">
        <section class="panel account-panel">
            <div class="section-head"><h2>{{ $data['title'] ?? 'Nowe ogłoszenie' }}</h2><span class="status-tag">{{ \App\Modules\Listings\Listing::STATUSES[$listing->status] }}</span></div>
            <p class="meta">{{ $listing->public_id }} · {{ config('listings.types.'.$data['kind']) }} · {{ $listing->owner?->name }}</p>
            <p class="price">{{ \App\Modules\Listings\ListingPrice::label($data['price_mode'] ?? 'fixed',$data['price_grosze'] ?? null,$data['price_to_grosze'] ?? null) }}</p>
            <p class="description">{{ $data['description'] ?? 'Brak opisu' }}</p>
            <x-listing.parameters :definitions="app(\App\Modules\Listings\CategoryRules::class)->definitions((int)$data['category_id'])" :parameters="$data['parameters'] ?? []" />
            <h3>Zdjęcia aktualnej wersji</h3>
            <div class="preview-photos">
                @forelse($listing->images as $image)
                    <a href="{{ route('admin.listings.image',[$listing->public_id,$image->id,1440]) }}"><img src="{{ route('admin.listings.image',[$listing->public_id,$image->id,360]) }}" width="200" height="140" alt="Otwórz zdjęcie {{ $loop->iteration }}" loading="lazy"></a>
                @empty
                    <p class="meta">Brak zdjęć w tej wersji.</p>
                @endforelse
            </div>
            @if($previous)
                <details class="wizard-option">
                    <summary>Porównaj z poprzednią rewizją</summary>
                    <div class="input-grid">
                        <div><h3>Poprzednio</h3><p>{{ $previous['title'] ?? '' }}</p><p class="price">{{ \App\Modules\Listings\ListingPrice::label($previous['price_mode'] ?? 'fixed',$previous['price_grosze'] ?? null,$previous['price_to_grosze'] ?? null) }}</p><p class="description">{{ $previous['description'] ?? '' }}</p></div>
                        <div><h3>Obecnie</h3><p>{{ $data['title'] ?? '' }}</p><p class="price">{{ \App\Modules\Listings\ListingPrice::label($data['price_mode'] ?? 'fixed',$data['price_grosze'] ?? null,$data['price_to_grosze'] ?? null) }}</p><p class="description">{{ $data['description'] ?? '' }}</p></div>
                    </div>
                    <div class="preview-photos">@foreach($previousPhotos as $image)<img src="{{ route('admin.listings.image',[$listing->public_id,$image->id,360]) }}" width="130" height="85" alt="Zdjęcie poprzedniej wersji {{ $loop->iteration }}" loading="lazy">@endforeach</div>
                </details>
            @endif
        </section>
        <aside>
            @if($control && $listing->status !== 'deleted')
                @include('admin.listings.visibility')
            @endif
            @can('listings.review')
                @if(in_array($listing->status,['awaiting_moderation','approved',...\App\Modules\Listings\Listing::ACTIVE],true))
                    <section class="panel account-panel">
                        <h2>Decyzja moderacji</h2>
                        <form class="account-form" method="post" action="{{ route('admin.listings.decision',$listing->public_id) }}" data-account-form>
                            @csrf
                            <div class="field"><label for="listing_decision">Działanie</label><select name="decision" id="listing_decision">
                                @foreach($listing->status === 'awaiting_moderation' ? ['approve'=>'Zatwierdź','changes'=>'Zażądaj poprawy','reject'=>'Odrzuć'] : ['suspend'=>'Wstrzymaj'] as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                            </select></div>
                            <x-ui.field name="reason" label="Powód decyzji" type="textarea" required minlength="8" maxlength="500" rows="3" />
                            <x-ui.field name="note" label="Notatka wewnętrzna (opcjonalnie)" type="textarea" maxlength="500" rows="3" />
                            <label class="operation-confirm"><input type="checkbox" name="confirm" value="1" required> Potwierdzam decyzję.</label>
                            <x-ui.button type="submit">Zapisz decyzję</x-ui.button>
                        </form>
                    </section>
                @endif
            @endcan
            <section class="panel account-panel">
                <h2>Historia właściciela</h2>
                @foreach($ownerHistory as $status=>$count)<p class="history-row">{{ \App\Modules\Listings\Listing::STATUSES[$status] }} · {{ $count }}</p>@endforeach
            </section>
        </aside>
    </div>
    <section class="panel account-panel">
        <h2>Historia ogłoszenia</h2>
        @forelse($history as $event)
            <div class="history-row">
                <strong>{{ \App\Modules\Listings\Listing::STATUSES[$event->old_status] }} → {{ \App\Modules\Listings\Listing::STATUSES[$event->new_status] }}</strong>
                <p class="meta">{{ \Illuminate\Support\Carbon::parse($event->created_at,'UTC')->timezone('Europe/Warsaw')->format('d.m.Y H:i') }} · {{ $event->actor_id ? 'Konto '.$event->actor_id : 'System' }}</p>
                @if($event->reason)<p>{{ $event->reason }}</p>@endif
                @if($event->internal_note)<p class="meta">Notatka wewnętrzna · {{ $event->internal_note }}</p>@endif
            </div>
        @empty
            <p class="meta">Brak zapisanych zmian stanu.</p>
        @endforelse
        {{ $history->links('components.ui.pagination') }}
    </section>
</x-layouts.admin>
