<x-layouts.admin title="Źródła i RSS">
    <div class="cms-admin-columns">
        <section class="panel cms-form"><h2>Rejestr źródeł</h2>@include('cms.admin.source-form',['source'=>null])
            <ul class="cms-records">@forelse($sources as $source)
                <li><strong>{{ $source->name }}</strong><small>{{ $source->active ? 'Aktywne' : 'Nieaktywne' }} @if($source->checked_at) · sprawdzono {{ \App\Modules\Advertising\Ads::warsaw($source->checked_at) }}@endif</small>
                    <p>{{ $source->licence }} · {{ $source->usage_rules }}</p>
                    @if($source->last_error)<p role="status">Status odczytu {{ $source->last_error }}</p>@endif
                    @if($source->active && $source->kind==='feed' && !empty(\App\Modules\Cms\Cms::settings()['import']))
                        <form method="post" action="{{ route('admin.cms.sources.pull',$source->id) }}">@csrf <x-ui.button type="submit" secondary>Odczytaj źródło</x-ui.button></form>
                    @endif
                    <details><summary>Edytuj źródło</summary>@include('cms.admin.source-form')</details>
                </li>@empty<li>Brak źródeł.</li>@endforelse</ul>{{ $sources->links() }}
        </section>
        <section class="panel cms-form">
            <h2>Tematy do opracowania</h2>
            <form method="post" class="cms-form" action="{{ route('admin.cms.sources.plan') }}">@csrf
                <label>Temat<input name="title" maxlength="160" required></label>
                <label>Identyfikator autora<input name="editor" maxlength="26"></label>
                <label>Termin korekty<input name="correction" type="datetime-local"></label>
                @include('cms.admin.offset',['name'=>'offset'])
                <label>Priorytet<input name="priority" type="number" min="1" max="3" value="1" required></label>
                <x-ui.button type="submit" secondary>Zaplanuj temat</x-ui.button>
            </form>
            <ul class="cms-records">@forelse($topics as $topic)<li><strong>{{ $topic->title }}</strong>
                @if($topic->source_url)<a rel="noopener noreferrer" href="{{ $topic->source_url }}">Źródło</a>@endif
                @if($topic->excerpt)<p>{{ $topic->excerpt }}</p>@endif
                @if($topic->material_id)<a href="{{ route('admin.cms.edit',$topic->material_id) }}">Otwórz szkic</a>
                @else @can('cms.author')<form method="post" action="{{ route('admin.cms.sources.draft',$topic->id) }}">@csrf <x-ui.button type="submit" secondary>Utwórz szkic z tematu</x-ui.button></form>@endcan @endif
            </li>@empty<li>Brak tematów.</li>@endforelse</ul>{{ $topics->links() }}
        </section>
    </div>
    <section class="panel cms-form"><h2>Ostatnie odczyty</h2><ul class="cms-records">
        @forelse($logs as $log)<li>{{ \App\Modules\Advertising\Ads::warsaw($log->created_at) }} · {{ $log->action==='feed.error' ? 'Błąd odczytu' : 'Odczytano' }} · {{ $log->detail }}</li>
        @empty<li>Brak historii odczytów.</li>@endforelse</ul></section>
</x-layouts.admin>
