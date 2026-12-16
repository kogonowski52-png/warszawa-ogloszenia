<x-layouts.admin title="Newsletter redakcji">
    <p>Potwierdzeni odbiorcy poza listą wykluczeń · <strong>{{ $subscribers }}</strong></p>
    <p>Transport testowy · {{ \App\Modules\Cms\CmsNewsletter::testMail() ? 'dostępny' : 'wyłączony' }}</p>
    <div class="cms-admin-columns">
        <form class="panel cms-form" method="post" action="{{ route('admin.cms.newsletters.store') }}">@csrf
            <h2>Nowe wydanie</h2>
            <label>Temat<input name="subject" required maxlength="140"></label>
            <label>Treść, akapity oddzielone pustym wierszem<textarea name="body" rows="8" maxlength="16000" required></textarea></label>
            <label>Szablon<select name="template"><option value="digest">Przegląd redakcyjny</option><option value="plain">Prosta wiadomość</option></select></label>
            <label>Temat odbiorców<select name="category_id"><option value="">Wszystkie</option>@foreach($categories as $id=>$name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></label>
            <label>Lokalizacja<select name="location_id"><option value="">Wszystkie</option>@foreach($locations as $id=>$name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></label>
            <x-ui.button type="submit">Zapisz wydanie</x-ui.button>
        </form>
        <div class="panel cms-form">
            <h2>Historia wysyłek i harmonogram</h2>
            <ul class="cms-records">@forelse($items as $item)
                <li><a href="{{ route('admin.cms.newsletters.preview',$item->public_id) }}">{{ $item->subject }}</a>
                    <small>{{ ['draft'=>'Szkic','scheduled'=>'Zaplanowany','sending'=>'W kolejce','complete'=>'Zakończony','cancelled'=>'Anulowany'][$item->state] }}
                        @if($item->scheduled_at) · {{ \App\Modules\Advertising\Ads::warsaw($item->scheduled_at) }}@endif</small>
                    @foreach($counts->get($item->id,collect()) as $count)<small>{{ ['queued'=>'W kolejce','sending'=>'Nadawanie','accepted'=>'Przyjęte przez SMTP','uncertain'=>'Niepewny wynik SMTP','skipped'=>'Pominięte'][$count->state] }} · {{ $count->total }}</small>@endforeach
                    @if(\App\Modules\Cms\CmsNewsletter::testMail())
                        <form class="cms-form" method="post" action="{{ route('admin.cms.newsletters.action',[$item->public_id,'test']) }}">@csrf
                            <x-ui.button type="submit" secondary>Wyślij próbę na moje konto testowe</x-ui.button></form>
                        @if($item->state==='draft')
                            <form class="cms-form" method="post" action="{{ route('admin.cms.newsletters.action',[$item->public_id,'schedule']) }}">@csrf
                                <label>Termin wysyłki<input type="datetime-local" name="at" required></label>
                                @include('cms.admin.offset',['name'=>'offset'])
                                <x-ui.button type="submit">Zaplanuj wysyłkę testową</x-ui.button>
                            </form>
                        @endif
                    @endif
                    @if(in_array($item->state,['draft','scheduled','sending'],true))
                        <form method="post" action="{{ route('admin.cms.newsletters.action',[$item->public_id,'cancel']) }}">@csrf
                            <x-ui.button type="submit" secondary>Anuluj wydanie</x-ui.button></form>
                    @endif
                </li>
            @empty<li>Brak przygotowanych wydań.</li>@endforelse</ul>{{ $items->links() }}
        </div>
    </div>
    <section class="panel cms-form"><h2>Lista wykluczeń</h2>
        <form class="cms-form cms-admin-filters" method="post" action="{{ route('admin.cms.newsletters.exclude') }}">@csrf
            <label>Identyfikator subskrypcji<input name="subscriber" maxlength="26" required></label>
            <label>Operacja<select name="exclude"><option value="1">Wyklucz</option><option value="0">Cofnij wykluczenie</option></select></label>
            <x-ui.button type="submit">Zapisz wykluczenie</x-ui.button>
        </form>
        <ul class="cms-records">@forelse($exclusions as $row)<li>{{ $row->public_id }} · {{ \App\Modules\Advertising\Ads::warsaw($row->excluded_at) }}</li>@empty<li>Brak zapisanych wykluczeń.</li>@endforelse</ul>
    </section>
</x-layouts.admin>
