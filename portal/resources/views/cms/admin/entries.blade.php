<x-layouts.admin title="Materiały redakcyjne">
    <form method="get" class="panel cms-form cms-admin-filters">
        <label>Tytuł<input name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100"></label>
        <label>Status<select name="state"><option value="">Wszystkie</option>@foreach(\App\Modules\Cms\Cms::STATES as $key=>$label)<option value="{{ $key }}" @selected(($filters['state'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></label>
        <label>Typ<select name="type"><option value="">Wszystkie</option>@foreach(\App\Modules\Cms\Cms::TYPES as $key=>[$label])<option value="{{ $key }}" @selected(($filters['type'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></label>
        <x-ui.button type="submit">Filtruj</x-ui.button>
    </form>
    <section class="panel cms-form">@include('cms.admin.entry-list',['items'=>$entries]){{ $entries->links() }}</section>
</x-layouts.admin>
