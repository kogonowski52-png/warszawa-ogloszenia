<x-layouts.admin title="Kalendarz redakcyjny">
    <form method="get" class="panel cms-form cms-admin-filters">
        <label>Zakres<select name="view">@foreach(['day'=>'Dzień','week'=>'Tydzień','month'=>'Miesiąc','list'=>'Lista'] as $key=>$label)<option value="{{ $key }}" @selected($mode===$key)>{{ $label }}</option>@endforeach</select></label>
        <label>Data<input type="date" name="date" value="{{ $date->toDateString() }}"></label>
        <x-ui.button type="submit">Pokaż terminy</x-ui.button>
    </form>
    <section class="panel cms-form">
        <h2>{{ $start->format('d.m.Y') }} do {{ $end->subDay()->format('d.m.Y') }}</h2>
        <div class="cms-admin-actions">
            <a class="btn secondary" href="{{ route('admin.cms.calendar',['view'=>$mode,'date'=>$start->subDay()->toDateString()]) }}">Poprzedni okres</a>
            <a class="btn secondary" href="{{ route('admin.cms.calendar',['view'=>$mode,'date'=>$end->toDateString()]) }}">Następny okres</a>
        </div>
        <ul class="cms-records">@forelse($entries as $item)<li><a href="{{ route('admin.cms.edit',$item->public_id) }}">{{ $item->draft_title }}</a>
            <small>{{ \App\Modules\Cms\Cms::STATES[$item->state] }} · priorytet {{ $item->priority }}
                @if($item->scheduled_at) · publikacja {{ \App\Modules\Advertising\Ads::warsaw($item->scheduled_at) }}@endif
                @if($item->correction_at) · korekta {{ \App\Modules\Advertising\Ads::warsaw($item->correction_at) }}@endif</small></li>
            @empty<li>Brak zaplanowanych publikacji lub korekt.</li>@endforelse</ul>{{ $entries->links() }}
    </section>
    @if($topics->isNotEmpty())<section class="panel cms-form"><h2>Planowane tematy</h2><ul class="cms-records">@foreach($topics as $topic)<li>{{ $topic->title }} <small>{{ \App\Modules\Advertising\Ads::warsaw($topic->correction_at) }} · priorytet {{ $topic->priority }}</small></li>@endforeach</ul></section>@endif
</x-layouts.admin>
