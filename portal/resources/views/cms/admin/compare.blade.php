<x-layouts.admin :title="'Porównanie wersji · '.$item->draft_title">
    <a class="btn secondary" href="{{ route('admin.cms.edit',$item->public_id) }}">Wróć do edytora</a>
    <p>Wersja {{ $version }} i wersja {{ $item->version }}.</p>
    @forelse($differences as $field=>[$before,$after])
        <section class="panel cms-form"><h2>{{ ['title'=>'Tytuł','blocks'=>'Treść blokowa','event'=>'Wydarzenie','lead'=>'Lead','slug'=>'Adres'][$field] ?? $field }}</h2>
            <div class="cms-admin-columns">@foreach([$before,$after] as $value)<pre class="cms-diff">{{ is_array($value) ? \App\Modules\Cms\Cms::json($value) : $value }}</pre>@endforeach</div>
        </section>
    @empty<p class="panel cms-form">Brak różnic między wersjami.</p>@endforelse
</x-layouts.admin>
