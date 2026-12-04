<x-layouts.account :title="'Ogłoszenia · '.$site->name" focus-mode>
    @include('business.nav')
    <section class="panel account-panel company-form"><h2>Rozpocznij ogłoszenie</h2>
        <p class="meta">Właściciel uzupełni i prześle szkic w istniejącym kreatorze ogłoszeń.</p>
        <form class="account-form" action="{{ route('business.listings.create',$site->public_id) }}" method="post">@csrf
            <input type="hidden" name="key" value="{{ old('key',(string)\Illuminate\Support\Str::uuid()) }}">
            <label>Kategoria<select name="category_id" required><option value="">Wybierz kategorię</option>@foreach($categories as $id=>$name)
                <option value="{{ $id }}">{{ $name }}</option>@endforeach</select></label>
            <label>Typ ogłoszenia<select name="kind" required>@foreach(config('listings.kinds') as $key=>$label)
                <option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label>
            <x-ui.button type="submit">Dodaj szkic</x-ui.button>
        </form>
    </section>
    <section class="panel account-panel"><h2>Ogłoszenia przypisane do firmy</h2>
        @forelse($offers as $item)<article class="company-review-row"><h3>{{ $item->title ?: 'Szkic ogłoszenia' }}</h3><p class="meta">{{ $item->status }}</p>
            @if($item->status === 'approved' && $site->state === 'published')
                <form method="post" action="{{ route('monetization.company.publish',[$site->public_id,$item->public_id]) }}">@csrf
                    <x-ui.button type="submit" secondary>Opublikuj zatwierdzone ogłoszenie</x-ui.button>
                </form>
            @endif
            @if(auth()->id()===$site->owner_id)<a class="text-link" href="{{ route('listings.mine') }}">Przejdź do Moich ogłoszeń</a>@endif
        </article>@empty<p class="meta">Brak przypisanych ogłoszeń.</p>@endforelse
        <x-ui.pagination :paginator="$offers" />
    </section>
</x-layouts.account>
