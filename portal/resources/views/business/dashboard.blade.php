<x-layouts.account :title="$site->name.' · Panel biznesowy'" focus-mode>
    @include('business.nav')
    @if(\App\Modules\Companies\CompanyAccess::permitted($site, auth()->user(), 'billing_read'))
        <p><a class="text-link" href="{{ route('finance.company', $site->public_id) }}">Rozliczenia i zakupy firmy</a></p>
        <p><a class="text-link" href="{{ route('monetization.company',$site->public_id) }}">Abonament i widoczność firmy</a></p>
    @endif
    <section class="panel account-panel company-dashboard"><div class="section-head">
        <div><h2>Stan wizytówki</h2><p>{{ ['draft'=>'Szkic','published'=>'Opublikowana','suspended'=>'Zawieszona'][$site->state] }} · {{ ['editing'=>'Edycja','pending'=>'Przekazana do moderacji','changes'=>'Wymaga zmian'][$site->submission] }}</p></div>
        <span class="company-package">Pakiet {{ $plan['label'] }}</span>
    </div>
    <div class="company-metrics">
        @foreach(['service'=>'Usługi','project'=>'Realizacje','branch'=>'Oddziały'] as $key=>$label)<div><strong>{{ $count[$key] ?? 0 }}</strong>{{ $label }}</div>@endforeach
        <div><strong>{{ $site->rating_count }}</strong>Opublikowane opinie</div>
        @if($inquiries!==null)<div><strong>{{ $inquiries }}</strong>Nieprzeczytane wiadomości firmy</div>@endif
    </div></section>
    @if($changes->isNotEmpty())<section class="panel account-panel"><h2>Decyzje dotyczące wizytówki</h2>
        <ul class="company-link-list">@foreach($changes as $change)@php($details=\App\Modules\Companies\CompanyData::decode($change->detail))
            <li><time>{{ \App\Modules\Messaging\MessageViews::time($change->created_at) }}</time> · {{ $details['reason'] ?? 'Zapisano decyzję o wizytówce.' }}</li>
        @endforeach</ul>
    </section>@endif
</x-layouts.account>
