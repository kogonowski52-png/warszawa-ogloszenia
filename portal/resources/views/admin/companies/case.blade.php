<x-layouts.admin :title="\App\Modules\Companies\CompanyCases::KINDS[$item->kind]">
    @include('admin.companies.nav')
    <div class="company-admin-grid">
        <section class="panel account-panel">
            <h2>{{ $site->name ?: 'Szkic wizytówki' }}</h2>
            <p class="meta">{{ \App\Modules\Companies\CompanyCases::STATES[$item->state] }} · {{ $item->created_at }} UTC</p>
            <p>Zgłoszenie od {{ $requester->name ?? 'usuniętego konta' }}</p>
            <p class="company-preline">{{ $item->note }}</p>
            @if($item->owner_note)<h3>Stanowisko dotychczasowego właściciela</h3><p class="company-preline">{{ $item->owner_note }}</p>@endif
            @if($item->decision)<h3>Uzasadnienie poprzedniej decyzji</h3><p>{{ $item->decision }}</p>@endif
            @if($review)<a class="text-link" href="{{ route('admin.companies.review', $review) }}">Przejdź do opinii</a>@endif
            <h3>Historia spraw firmy</h3>
            @foreach($history as $event)<details class="company-evidence"><summary>{{ $event->created_at }} UTC · {{ $event->action }}</summary><pre>{{ $event->detail }}</pre></details>@endforeach
        </section>
        <section class="panel account-panel">
            <h2>Rozstrzygnięcie sprawy</h2>
            <form method="post" class="account-form" action="{{ route('admin.companies.case.decision', $item->public_id) }}">
                @csrf
                <label>Decyzja <select name="action"><option value="approved">Uwzględnij</option><option value="rejected">Odrzuć</option><option value="details">Poproś o uzupełnienie</option><option value="revoked">Cofnij weryfikację</option></select></label>
                @if(in_array($item->kind, ['verify','ownership'], true))
                    <fieldset><legend>Potwierdzone informacje</legend>
                        @foreach(\App\Modules\Companies\CompanyCases::CHECKS as $key=>$label)
                            <label class="company-check"><input type="checkbox" name="checks[]" value="{{ $key }}"> {{ $label }}</label>
                        @endforeach
                    </fieldset>
                    @if($item->kind === 'verify')<label>Ważność w dniach <input type="number" name="days" min="7" max="365" value="180"></label>@endif
                @endif
                <label>Uzasadnienie <textarea name="reason" minlength="10" maxlength="600" required>{{ old('reason') }}</textarea></label>
                <button class="btn primary">Zapisz rozstrzygnięcie</button>
            </form>
        </section>
    </div>
</x-layouts.admin>
