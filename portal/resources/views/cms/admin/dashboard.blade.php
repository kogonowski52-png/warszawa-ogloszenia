<x-layouts.admin title="Pulpit redakcyjny">
    <div class="cms-admin-actions"><a class="btn secondary" href="{{ route('cms.index','aktualnosci') }}">Otwórz aktualności</a>
        @can('cms.author')<a class="btn primary" href="{{ route('admin.cms.create') }}">Dodaj materiał</a>@endcan
        <a class="btn secondary" href="{{ route('admin.cms.calendar') }}">Kalendarz</a>
    </div>
    <div class="cms-metrics">
        @foreach(\App\Modules\Cms\Cms::STATES as $key=>$label)
            <a class="panel cms-metric" href="{{ route('admin.cms.entries',['state'=>$key]) }}"><span>{{ $label }}</span><strong>{{ number_format($counts[$key] ?? 0,0,',',' ') }}</strong></a>
        @endforeach
        @foreach($statistics as $label=>$number)<div class="panel cms-metric"><span>{{ $label }}</span><strong>{{ number_format($number,0,',',' ') }}</strong></div>@endforeach
    </div>
    <div class="cms-admin-columns">
        <section class="panel cms-form"><h2>Ostatnie materiały</h2>@include('cms.admin.entry-list',['items'=>$recent])</section>
        <section class="panel cms-form"><h2>Najnowsza aktywność</h2>
            <ul class="cms-records">@forelse($activity as $row)<li><a href="{{ route('admin.cms.edit',$row->public_id) }}">{{ $row->draft_title }}</a><small>{{ $row->action }} · {{ \App\Modules\Advertising\Ads::warsaw($row->created_at) }}</small></li>
                @empty<li>Brak decyzji i zapisanych wersji.</li>@endforelse</ul>
        </section>
    </div>
</x-layouts.admin>
