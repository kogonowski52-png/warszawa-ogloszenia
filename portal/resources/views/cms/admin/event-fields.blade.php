<fieldset class="cms-editor-core"><legend>Wydarzenie</legend>
    @foreach(['organizer'=>['Organizator',160],'venue'=>['Miejsce',150],'address'=>['Adres',240],'price'=>['Cena wstępu',85],
        'website'=>['Strona wydarzenia',500],'tickets'=>['Informacje o biletach',500],'repeat'=>['Informacja o cykliczności',150]] as $name=>[$label,$max])
        <label>{{ $label }}<input name="event[{{ $name }}]" maxlength="{{ $max }}" value="{{ old('event.'.$name,$body['event'][$name] ?? '') }}"></label>
    @endforeach
    <label>Status wydarzenia<select name="event[status]">@foreach(\App\Modules\Cms\CmsData::EVENT_STATES as $key=>$label)<option value="{{ $key }}" @selected(($body['event']['status'] ?? '')===$key)>{{ $label }}</option>@endforeach</select></label>
    <label>Rozpoczęcie<input type="datetime-local" name="event[starts]" value="{{ $body['event']['starts'] ?? '' }}"></label>
    @include('cms.admin.offset',['name'=>'event[offset]','value'=>$body['event']['offset'] ?? null])
    <label>Zakończenie<input type="datetime-local" name="event[ends]" value="{{ $body['event']['ends'] ?? '' }}"></label>
    @include('cms.admin.offset',['name'=>'event[end_offset]','value'=>$body['event']['end_offset'] ?? null])
</fieldset>
