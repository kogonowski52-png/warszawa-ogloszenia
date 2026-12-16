<x-layouts.admin :title="$title">
    <div class="cms-admin-columns">
        <form class="panel cms-form" method="post" action="{{ route('admin.cms.taxonomy.save',$kind) }}">@csrf
            <h2>{{ $row ? 'Edytuj pozycję' : 'Dodaj pozycję' }}</h2>
            <input type="hidden" name="id" value="{{ $row->id ?? '' }}">
            <label>{{ $kind === 'autorzy' ? 'Nazwa lub pseudonim' : 'Nazwa' }}<input name="label" required maxlength="120" value="{{ old('label',$row->display_name ?? $row->label ?? '') }}"></label>
            <label>Adres w portalu<input name="slug" maxlength="90" value="{{ old('slug',$row->slug ?? '') }}"></label>
            @if($kind !== 'tagi')
                <label>Widoczność<select name="visible"><option value="0">Ukryta</option><option value="1" @selected($row->visible ?? $kind === 'kategorie')>Publiczna</option></select></label>
                <label>Grafika<select name="media_id"><option value="">Brak</option>@foreach($media as $id=>$label)<option value="{{ $id }}" @selected((int)($row->media_id ?? $row->avatar_id ?? 0) === $id)>{{ $label }}</option>@endforeach</select></label>
            @endif
            @if($kind === 'kategorie')
                <label>Kategoria nadrzędna<select name="parent_id"><option value="">Kategoria główna</option>@foreach($parents as $id=>$label)<option value="{{ $id }}" @selected((int)($row->parent_id ?? 0)===$id)>{{ $label }}</option>@endforeach</select></label>
                <label>Powiązana kategoria ogłoszeń<select name="catalog_category_id"><option value="">Brak</option>@foreach($catalog as $id=>$label)<option value="{{ $id }}" @selected((int)($row->catalog_category_id ?? 0)===$id)>{{ $label }}</option>@endforeach</select></label>
                <label>Kolejność<input type="number" min="1" max="999" name="position" value="{{ $row->position ?? 10 }}" required></label>
                <label>Opis<textarea name="description" rows="3" maxlength="450">{{ $row->description ?? '' }}</textarea></label>
                <label>Tytuł SEO<input name="seo_title" maxlength="70" value="{{ $row->seo_title ?? '' }}"></label>
                <label>Opis SEO<input name="seo_description" maxlength="170" value="{{ $row->seo_description ?? '' }}"></label>
            @elseif($kind === 'autorzy')
                <label>Identyfikator konta w administracji<input name="user" maxlength="26" value="{{ $owner }}"></label>
                <label>Specjalizacja<input name="specialty" maxlength="150" value="{{ $row->specialty ?? '' }}"></label>
                <label>Biogram<textarea name="biography" rows="4" maxlength="1600">{{ $row->biography ?? '' }}</textarea></label>
                <label>Doświadczenie<textarea name="experience" rows="3" maxlength="700">{{ $row->experience ?? '' }}</textarea></label>
                <label>Linki HTTPS, po jednym w wierszu<textarea name="links" rows="3" maxlength="1500">{{ $row ? implode("\n",\App\Modules\Cms\Cms::decode($row->links)) : '' }}</textarea></label>
            @endif
            <x-ui.button type="submit">Zapisz</x-ui.button>
        </form>
        <section class="panel cms-form"><h2>{{ $title }}</h2>
            <ul class="cms-records">@forelse($rows as $item)<li><a href="{{ route('admin.cms.taxonomy',[$kind,'edycja'=>$item->id]) }}">{{ $item->label ?? $item->display_name }}</a><small>{{ $item->slug }}</small></li>
                @empty<li>Brak pozycji.</li>@endforelse</ul>{{ $rows->links() }}
        </section>
    </div>
</x-layouts.admin>
