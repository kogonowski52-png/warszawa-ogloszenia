@if($invites->isNotEmpty())
    <section class="panel account-panel"><h2>Historia zaproszeń</h2>
        <ul class="company-link-list">@foreach($invites as $invite)<li>{{ $invite->name }} ·
            {{ $invite->used_at ? 'Wykorzystane' : ($invite->revoked_at ? 'Cofnięte' : ($invite->expires_at<=now()->toDateTimeString()?'Wygasłe':'Oczekujące')) }}
            · {{ \App\Modules\Messaging\MessageViews::time($invite->created_at) }}
        </li>@endforeach</ul>
    </section>
@endif
