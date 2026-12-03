<nav class="jobs-tabs" aria-label="Administracja giełdy">
    @can('requests.moderate')
        @foreach(['moderation'=>'Moderacja','all'=>'Wszystkie','active'=>'Aktywne','completed'=>'Realizacje','offers'=>'Oferty','matched'=>'Dopasowania','invites'=>'Zaproszenia','cases'=>'Sprawy','audit'=>'Audyt'] as $value=>$label)
            <a href="{{ route('jobs.admin.index',['tab'=>$value]) }}" @if(request()->routeIs('jobs.admin.index') && request('tab','moderation')===$value) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    @endcan
    @can('requests.configure')
        <a href="{{ route('jobs.admin.settings') }}" @if(request()->routeIs('jobs.admin.settings')) aria-current="page" @endif>Ustawienia i cenniki</a>
        <a href="{{ route('jobs.admin.stats') }}" @if(request()->routeIs('jobs.admin.stats')) aria-current="page" @endif>Statystyki</a>
    @endcan
    @can('requests.credits')
        <a href="{{ route('jobs.admin.credits') }}" @if(request()->routeIs('jobs.admin.credits')) aria-current="page" @endif>Kredyty</a>
    @endcan
</nav>
