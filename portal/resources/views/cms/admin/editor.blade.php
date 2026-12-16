<x-layouts.admin :title="$entry ? $entry->draft_title : 'Dodaj materiał'">
    <div class="cms-admin-actions">
        <a class="btn secondary" href="{{ route('admin.cms.entries') }}">Wszystkie materiały</a>
        @if($entry)
            <span class="cms-mark cms-editor-status">{{ \App\Modules\Cms\Cms::STATES[$entry->state] }}</span>
            <a class="btn secondary" data-cms-preview-link href="{{ route('admin.cms.preview',[$entry->public_id,$entry->version]) }}">Podgląd</a>
            @if($live=\App\Modules\Cms\CmsRead::publications()->where('p.entry_id',$entry->id)->first())
                <a class="btn secondary" href="{{ \App\Modules\Cms\CmsRead::url($live) }}">Otwórz opublikowaną wersję</a>
            @endif
        @endif
    </div>
    @if(($editable || $seo) && ($entry->state ?? '') !== 'archived')
    <form class="panel cms-form" method="post" action="{{ $entry ? route('admin.cms.update',$entry->public_id) : route('admin.cms.store') }}"
        @if($entry && $editable) data-cms-autosave @endif>
        @csrf
        @if($entry)<input type="hidden" name="version" value="{{ $entry->version }}">
        @else<input type="hidden" name="type" value="{{ $type }}"><label>Typ materiału<select data-cms-type-select>
            @foreach(\App\Modules\Cms\Cms::TYPES as $key=>[$label])
                @unless($key==='sponsored')<option value="{{ route('admin.cms.create',['type'=>$key]) }}" @selected($type===$key)>{{ $label }}</option>@endunless
            @endforeach
        </select></label>@endif
        @if($editable)
            <div class="cms-editor-core">
                <label>Tytuł<input name="title" value="{{ old('title',$body['title'] ?? '') }}" maxlength="160" required></label>
                <label>Podtytuł<input name="subtitle" value="{{ old('subtitle',$body['subtitle'] ?? '') }}" maxlength="150"></label>
                <label class="cms-form-wide">Lead<textarea name="lead" rows="3" maxlength="500">{{ old('lead',$body['lead'] ?? '') }}</textarea></label>
                @foreach(['category_id'=>['Kategoria',$categories],'author_id'=>['Autor',$authors],'location_id'=>['Lokalizacja',$locations],'cover'=>['Zdjęcie główne',$media]] as $name=>[$label,$choices])
                    <label>{{ $label }}<select name="{{ $name }}"><option value="">Wybierz</option>
                        @foreach($choices as $key=>$option)<option value="{{ $key }}" @selected((string)old($name,$body[$name] ?? '') === (string)$key)>{{ $option }}</option>@endforeach
                    </select></label>
                @endforeach
                <label class="cms-form-wide">Tagi<select name="tags[]" multiple size="4">
                    @foreach($tags as $id=>$tag)<option value="{{ $id }}" @selected(in_array((string)$id,array_map('strval',old('tags',$body['tags'] ?? [])),true))>{{ $tag }}</option>@endforeach
                </select></label>
            </div>
            <div class="cms-editor-flags">
                @foreach(['featured'=>'Wyróżniony w redakcji','local_related'=>'Powiązania według kategorii i lokalizacji','ads'=>'Kwalifikuje się do reklam','sensitive'=>'Wymaga odrębnej akceptacji'] as $name=>$label)
                    <label><input type="hidden" name="{{ $name }}" value="0"><input type="checkbox" name="{{ $name }}" value="1" @checked(old($name,$body[$name] ?? false))> {{ $label }}</label>
                @endforeach
            </div>
            <section class="cms-editor-blocks" data-cms-editor>
                <h2>Treść blokowa</h2>
                <textarea class="cms-block-json" name="blocks_json" rows="5" aria-label="Treść blokowa w formacie JSON">{{ old('blocks_json',\App\Modules\Cms\Cms::json($body['blocks'] ?? [])) }}</textarea>
                <div data-cms-list></div>
                <div class="cms-admin-actions" data-cms-block-tools hidden>
                    <label>Rodzaj bloku<select data-cms-block-type>@foreach(\App\Modules\Cms\CmsData::BLOCKS as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label>
                    <button class="btn secondary" type="button" data-cms-add>Dodaj blok</button>
                </div>
                <template data-cms-media-options>@foreach($media as $id=>$label)<option value="{{ $id }}">{{ $label }}</option>@endforeach</template>
                <template data-cms-actions>@foreach(\App\Modules\Cms\CmsData::ACTIONS as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</template>
                <p class="meta">Użyj przycisków przesuń w górę i przesuń w dół, aby zmienić kolejność klawiaturą.</p>
            </section>
            <div class="cms-editor-core">
                <label>Źródła, po jednym w wierszu w formacie nazwa | adres HTTPS<textarea name="sources_text" rows="4" maxlength="5000">{{ old('sources_text',implode("\n",array_map(fn($source)=>$source['name'].' | '.$source['url'],$body['sources'] ?? []))) }}</textarea></label>
                <label>Powiązane artykuły, identyfikatory oddzielone spacją<textarea name="related_text" rows="4" maxlength="400">{{ old('related_text',implode(' ',$body['related'] ?? [])) }}</textarea></label>
            </div>
            @if($type==='event') @include('cms.admin.event-fields') @endif
            @if($type==='legal')
                <fieldset class="cms-editor-core"><legend>Wersja dokumentu</legend>
                    <label>Typ dokumentu<select name="legal[document]"><option value="">Wybierz</option>@foreach(\App\Modules\Cms\Cms::LEGAL as $value=>$label)<option value="{{ $value }}" @selected(($body['legal']['document'] ?? '')===$value)>{{ $label }}</option>@endforeach</select></label>
                    <label>Numer wersji<input name="legal[version]" maxlength="50" value="{{ $body['legal']['version'] ?? '' }}"></label>
                    <label>Termin obowiązywania<input type="datetime-local" name="legal[effective]" value="{{ $body['legal']['effective'] ?? '' }}"></label>
                    @include('cms.admin.offset',['name'=>'legal[offset]','value'=>$body['legal']['offset'] ?? null])
                </fieldset>
            @endif
        @endif
        @if($seo)
            <details class="cms-fieldset" open><summary>SEO i udostępnianie</summary>
                <div class="cms-editor-core">
                    @foreach(['slug'=>['Adres w portalu',90],'meta_title'=>['Tytuł SEO',70],'meta_description'=>['Opis SEO',170],'canonical'=>['Adres kanoniczny',500],
                        'keywords'=>['Słowa i tematy',220],'og_title'=>['Tytuł udostępniania',80],'og_description'=>['Opis udostępniania',180]] as $name=>[$label,$max])
                        <label>{{ $label }}<input name="{{ $name }}" value="{{ old($name,$body[$name] ?? '') }}" maxlength="{{ $max }}"></label>
                    @endforeach
                    <label>Indeksowanie<select name="robots"><option value="index">Indeksuj po publikacji</option><option value="noindex" @selected(($body['robots'] ?? '') === 'noindex')>Noindex</option></select></label>
                    <label>Zdjęcie udostępniania<select name="share_image"><option value="">Zdjęcie główne</option>@foreach($media as $id=>$name)<option value="{{ $id }}" @selected(($body['share_image'] ?? '')===$id)>{{ $name }}</option>@endforeach</select></label>
                </div>
                <aside class="cms-seo-preview"><span>Podgląd metadanych</span><strong data-cms-seo-title>{{ ($body['meta_title'] ?? null) ?: ($body['title'] ?? 'Tytuł materiału') }}</strong><p data-cms-seo-description>{{ ($body['meta_description'] ?? null) ?: ($body['lead'] ?? '') }}</p></aside>
            </details>
        @endif
        <label>Uzasadnienie zmiany<input name="reason" maxlength="250"></label>
        <div class="cms-admin-actions"><x-ui.button type="submit">Zapisz szkic</x-ui.button>
            <span data-cms-save-status role="status">@if($entry) Wersja {{ $entry->version }} @endif</span></div>
    </form>
    @endif
    @if($entry)
        <div class="cms-admin-columns">
            <section class="panel cms-form"><h2>Decyzje i harmonogram</h2>
                @include('cms.admin.workflow')
                @can('cms.edit')
                    <form class="cms-form" method="post" action="{{ route('admin.cms.plan',$entry->public_id) }}">@csrf
                        <label>Identyfikator redaktora<input name="editor" maxlength="26" value="{{ $entry->editor_id ? \Illuminate\Support\Facades\DB::table('users')->where('id',$entry->editor_id)->value('public_id') : '' }}"></label>
                        <label>Termin korekty<input name="correction" type="datetime-local" value="{{ $entry->correction_at ? \App\Modules\Advertising\Ads::warsaw($entry->correction_at,'Y-m-d\TH:i') : '' }}"></label>
                        @include('cms.admin.offset',['name'=>'offset'])
                        <label>Priorytet<select name="priority">@foreach([1=>'Zwykły',2=>'Ważny',3=>'Pilny'] as $score=>$label)<option value="{{ $score }}" @selected($score===$entry->priority)>{{ $label }}</option>@endforeach</select></label>
                        <x-ui.button type="submit" secondary>Zapisz zadanie</x-ui.button>
                    </form>
                @endcan
            </section>
            <section class="panel cms-form"><h2>Historia wersji</h2>
                <ul class="cms-records">@foreach($history as $revision)
                    <li><div class="cms-admin-actions"><a href="{{ route('admin.cms.preview',[$entry->public_id,$revision->number]) }}">Wersja {{ $revision->number }}</a>
                    <a href="{{ route('admin.cms.compare',[$entry->public_id,$revision->number]) }}">Porównaj</a></div>
                    <small>{{ $revision->author_name }} · {{ \App\Modules\Advertising\Ads::warsaw($revision->created_at) }} · {{ $revision->reason }}</small>
                    @if($editable && $revision->number < $entry->version && $entry->state !== 'archived')
                        <details><summary>Przywróć wersję</summary>
                            <form method="post" action="{{ route('admin.cms.restore',[$entry->public_id,$revision->number]) }}" class="cms-form">
                                @csrf <input type="hidden" name="version" value="{{ $entry->version }}">
                                <label>Powód przywrócenia<input name="reason" required maxlength="160"></label>
                                <x-ui.button type="submit" secondary>Przywróć do szkicu</x-ui.button>
                            </form>
                        </details>
                    @endif</li>
                @endforeach</ul>
            </section>
        </div>
        <section class="panel cms-form"><h2>Historia decyzji i notatki</h2>
            <ul class="cms-records">@foreach($activity as $item)<li><strong>{{ $item->action }}</strong><small>{{ \App\Modules\Advertising\Ads::warsaw($item->created_at) }} {{ $item->detail }}</small></li>@endforeach</ul>
        </section>
    @endif
</x-layouts.admin>
