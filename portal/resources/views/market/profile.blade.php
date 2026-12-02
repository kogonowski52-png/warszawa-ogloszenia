<x-layouts.public :title="$user->name" :canonical="route('profile.public', $user->public_id)">
    <div class="wrap page">
        <x-ui.breadcrumb label="Profil ogłoszeniodawcy" />
        <section class="panel seller-summary">
            @if($user->profile->avatar_key)
                <img class="profile-avatar" src="{{ route('profile.avatar', $user->public_id) }}" width="84" height="84" alt="">
            @endif
            <div>
                <p class="meta">{{ $user->account_type === 'company' ? 'Konto firmowe' : 'Konto prywatne' }}</p>
                <h1>{{ $user->name }}</h1>
                @if($user->created_at)<p class="meta">W portalu od {{ $user->created_at->timezone('Europe/Warsaw')->locale('pl')->isoFormat('D MMMM YYYY') }}</p>@endif
                @if($user->profile->show_location && $user->profile->location)<p>{{ $user->profile->location->name }}</p>@endif
                @if($user->profile->bio)<p class="description">{{ $user->profile->bio }}</p>@endif
            </div>
        </section>
        <h2>Aktywne ogłoszenia ({{ $count }})</h2>
        @if($listings->isEmpty())
            <x-ui.empty title="Brak aktywnych ogłoszeń" description="Opublikowane oferty tego użytkownika pojawią się w tym miejscu." />
        @else
            <div class="listing-grid">@foreach($listings as $listing)<x-market.card :listing="$listing" />@endforeach</div>
            {{ $listings->links('components.ui.pagination') }}
        @endif
    </div>
</x-layouts.public>
