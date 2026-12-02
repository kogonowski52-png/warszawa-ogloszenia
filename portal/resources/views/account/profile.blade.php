<x-layouts.account title="Mój profil">
    <section class="panel account-panel">
        <div class="section-head"><h2>Dane profilu</h2>@if($user->profile?->is_public)<a class="text-link" href="{{ route('profile.public', $user->public_id) }}">Zobacz profil publiczny</a>@endif</div>
        <form class="account-form" method="post" action="{{ route('account.profile.save') }}" data-account-form>
            @csrf
            <x-ui.field name="name" label="Imię lub nazwa wyświetlana" :value="$user->name" autocomplete="nickname" required maxlength="120" />
            <x-ui.field name="phone" label="Prywatny numer telefonu" :value="$user->profile?->phone ?? ''" type="tel" autocomplete="tel" maxlength="16" />
            <div class="field"><label for="location_id">Preferowana lokalizacja</label>
                <select id="location_id" name="location_id"><option value="">Bez lokalizacji</option>@foreach($locations as $location)<option value="{{ $location->id }}" @selected((string) old('location_id', $user->profile?->location_id) === (string) $location->id)>{{ $location->name }}</option>@endforeach</select>
            </div>
            <x-ui.field name="bio" label="Opis publiczny (opcjonalnie)" :value="$user->profile?->bio ?? ''" type="textarea" rows="4" maxlength="800" />
            <x-ui.button type="submit">Zapisz profil</x-ui.button>
        </form>
    </section>
    <section class="panel account-panel">
        <h2>Zdjęcie profilowe</h2>
        @if($user->profile?->avatar_key)
            <img class="profile-avatar" src="{{ route('account.avatar') }}" width="84" height="84" alt="Twoje zdjęcie profilowe">
        @endif
        <form class="account-form" method="post" action="{{ route('account.avatar.save') }}" enctype="multipart/form-data" data-account-form>
            @csrf
            <x-ui.field name="image" label="Zdjęcie JPG, PNG lub WebP" type="file" accept="image/jpeg,image/png,image/webp" hint="Maks. 2 MB. Oba boki co najmniej 64 px." required />
            <x-ui.button type="submit">Prześlij zdjęcie</x-ui.button>
        </form>
        @if($user->profile?->avatar_key)
            <form class="form-links" method="post" action="{{ route('account.avatar.delete') }}">@csrf @method('DELETE') <x-ui.button type="submit" secondary>Usuń zdjęcie</x-ui.button></form>
        @endif
    </section>
</x-layouts.account>
