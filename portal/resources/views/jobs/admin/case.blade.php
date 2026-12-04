<x-layouts.admin :title="\App\Modules\ServiceRequests\RequestCases::KINDS[$record->kind]">
    <div class="jobs-flow">@include('jobs.admin.nav')
    <section class="panel jobs-content"><h2>{{ $record->title ?? 'Zlecenie' }}</h2><p class="jobs-badge">{{ \App\Modules\ServiceRequests\RequestCases::STATES[$record->state] }}</p>
        <p class="jobs-prose">{{ $record->reason }}</p>@if($record->decision)<p class="jobs-prose">{{ $record->decision }}</p>@endif
        <a class="text-link" href="{{ route('jobs.admin.show',$record->job_id) }}">Otwórz zgłoszone zlecenie</a>
    </section>
    @if(in_array($record->state,['open','details'],true))
        @can('requests.evidence')
            <section class="panel jobs-content"><h2>Dowody w sprawie</h2>
                @if($draft !== null) @include('jobs.snapshot',['data'=>$draft]) @endif
                @if($evidence)
                    @php($data = \App\Modules\ServiceRequests\RequestData::decode($evidence->terms))
                    <h3>Zaakceptowany zakres</h3><p class="jobs-prose">{{ $data['scope'] }}</p>@include('jobs.estimate')
                @endif
                <form class="jobs-form" method="post" action="{{ route('jobs.admin.evidence',$record->public_id) }}">@csrf
                    <label class="jobs-field">Cel dostępu do dowodów<input name="purpose" required minlength="8" maxlength="400"></label><x-ui.button secondary type="submit">Pokaż dowody i zapisz audyt</x-ui.button>
                </form>
            </section>
        @endcan
        <section class="panel jobs-content"><h2>Rozpatrzenie</h2>
            <form class="jobs-form" method="post" action="{{ route('jobs.admin.decide',$record->public_id) }}">@csrf
                <label class="jobs-field">Decyzja<select name="state"><option value="details">Poproś o informacje</option><option value="upheld">Uwzględnij</option><option value="dismissed">Zamknij</option></select></label>
                <label class="jobs-field">Uzasadnienie<textarea name="reason" required minlength="8" maxlength="600"></textarea></label>
                @can('requests.credits') @if($record->kind==='contact')<label class="jobs-check"><input type="checkbox" name="refund" value="1"> Zwróć wykorzystane uprawnienie po uwzględnieniu reklamacji</label>@endif @endcan
                <x-ui.button type="submit">Zapisz decyzję</x-ui.button>
            </form>
        </section>
    @endif
    </div>
</x-layouts.admin>
