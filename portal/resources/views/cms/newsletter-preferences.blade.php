<div class="cms-editor-core">
    @foreach(['themes'=>['Tematy',$categories,\App\Modules\Cms\Cms::decode($subscription?->purposes)],'locations'=>['Lokalizacje',$locations,\App\Modules\Cms\Cms::decode($subscription?->locations)]] as $name=>[$label,$choices,$selected])
        <label>{{ $label }}<select name="{{ $name }}[]" multiple size="5">
            @foreach($choices as $key=>$option)<option value="{{ $key }}" @selected(in_array((int)$key,$selected,true))>{{ $option }}</option>@endforeach
        </select></label>
    @endforeach
</div>
<p class="meta">Możesz wybrać kilka pozycji. Pusty wybór obejmuje wszystkie.</p>
