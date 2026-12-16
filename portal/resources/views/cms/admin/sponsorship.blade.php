<x-layouts.admin title="Artykuły sponsorowane">
    <section class="panel cms-form"><h2>Briefy reklamodawców</h2>
        <ul class="cms-records">@forelse($briefs as $brief)<li><strong>{{ $brief->subject }}</strong> · {{ $brief->sponsor }}
            <small>{{ \App\Modules\Advertising\SponsoredBriefs::STATES[$brief->state] }} · {{ $brief->granted_item_id ? 'Świadczenie rozliczone' : 'Oczekiwanie na świadczenie' }}</small>
            <p>{{ $brief->instructions }}</p>
            @if($brief->material_id)<a href="{{ route('admin.cms.edit',$brief->material_id) }}">Otwórz szkic</a>@endif
            @if(in_array($brief->state,['review','approved'],true))
                <form class="cms-form" method="post" action="{{ route('admin.cms.sponsorship.review',$brief->public_id) }}">@csrf
                    <label>Decyzja<select name="action"><option value="approve">Zatwierdź i otwórz szkic</option><option value="reject">Odrzuć materiał</option></select></label>
                    <label>Uzasadnienie<input name="reason" maxlength="220" required></label><x-ui.button type="submit">Zapisz decyzję briefu</x-ui.button>
                </form>
            @endif
        </li>@empty<li>Brak otrzymanych materiałów.</li>@endforelse</ul>{{ $briefs->links() }}
    </section>
    @can('advertising.prices')
        <section class="panel cms-form"><h2>Warunki pakietów</h2><a href="{{ route('admin.finance.section','products') }}">Ceny w module finansów</a>
            @foreach($packages as $package)
                @php($options=\App\Modules\Finance\Finance::decode($package->delivery))
                <details class="cms-fieldset"><summary>{{ $package->name }}</summary><p>{{ $package->description }}</p>
                    <form class="cms-form" method="post" action="{{ route('admin.cms.sponsorship.package',$package->public_id) }}">@csrf
                        <div class="cms-editor-core">
                            @foreach(['days'=>['Długość kampanii w dniach',$package->period_days,1,365],'photos'=>['Liczba zdjęć',$options['photos'],1,16],
                                'featured_days'=>['Dni wyróżnienia',$options['featured_days'],0,365],'places'=>['Miejsca dziennie',$options['places'],1,20]] as $key=>[$label,$value,$min,$max])
                                <label>{{ $label }}<input type="number" name="{{ $key }}" value="{{ $value }}" min="{{ $min }}" max="{{ $max }}" required></label>
                            @endforeach
                            <label>Baner<select name="banner"><option value="0">Bez banera</option><option value="1" @selected($options['banner'])>Wymaga rezerwacji banera</option></select></label>
                            <label>Wersja warunków<input name="terms" value="{{ $options['terms'] }}" maxlength="40" required></label>
                            <label>Stan pakietu<select name="state"><option value="draft">Szkic</option><option value="active" @selected($package->state==='active')>Aktywny w trybie kontrolowanym</option></select></label>
                        </div>
                        <x-ui.button type="submit">Zapisz pakiet</x-ui.button>
                    </form>
                </details>
            @endforeach
        </section>
    @endcan
</x-layouts.admin>
