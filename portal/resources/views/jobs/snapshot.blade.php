@if(isset($data['description']))
    <section><h2>Opis zlecenia</h2><p class="jobs-prose">{{ $data['description'] }}</p></section>
@endif
@if(!empty($data['properties']))
    <section><h2>Parametry zlecenia</h2><dl class="jobs-facts">
        @foreach($data['properties'] as $field)<div><dt>{{ $field['name'] }}</dt><dd>{{ $field['value'] }}</dd></div>@endforeach
    </dl></section>
@endif
@if(isset($data['schedule']))
    <section><h2>Harmonogram</h2><dl class="jobs-facts">
        <div><dt>Preferowany termin</dt><dd>{{ \App\Modules\ServiceRequests\RequestData::SCHEDULES[$data['schedule']] }}</dd></div>
        @if(!empty($data['start_on']))<div><dt>Początek</dt><dd>{{ $data['start_on'] }}</dd></div>@endif
        @if(!empty($data['end_on']))<div><dt>Koniec przedziału</dt><dd>{{ $data['end_on'] }}</dd></div>@endif
        @if(!empty($data['duration']))<div><dt>Czas prac</dt><dd>{{ $data['duration'] }}</dd></div>@endif
    </dl></section>
@endif
