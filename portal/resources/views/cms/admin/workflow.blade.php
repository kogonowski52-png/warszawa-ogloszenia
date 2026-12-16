@php
    $decisions = [];
    if ($editable && in_array($entry->state,['draft','changes'],true)) $decisions['submit'] = 'Wyślij do weryfikacji';
    if (auth()->user()->can('cms.review') && $entry->state === 'review') $decisions += ['approve'=>'Zaakceptuj','changes'=>'Odeślij do poprawy'];
    if ($editable) $decisions['note']='Dodaj notatkę';
    $releases = [];
    if (auth()->user()->can('cms.legal') && $entry->state === 'approved' && ($entry->type === 'legal' || !empty($body['sensitive']))) $releases['legal']='Zatwierdź odrębnie';
    if (auth()->user()->can('cms.publish')) {
        if (in_array($entry->state,['approved','scheduled'],true)) $releases += ['publish'=>'Opublikuj','schedule'=>'Zaplanuj publikację'];
        if ($entry->state !== 'archived') $releases += ['pause'=>'Wstrzymaj','archive'=>'Zarchiwizuj'];
        else $releases['reopen']='Wznów edycję';
    }
@endphp
@foreach(['change'=>$decisions,'release'=>$releases] as $route=>$actions)
    @foreach($actions as $action=>$label)
        <details class="cms-fieldset">
            <summary>{{ $label }}</summary>
            <form class="cms-form" method="post" action="{{ route('admin.cms.'.$route,[$entry->public_id,$action]) }}">
                @csrf <input type="hidden" name="version" value="{{ $entry->version }}">
                @if($action === 'schedule')
                    <label>Termin publikacji<input type="datetime-local" name="at" required></label>
                    @include('cms.admin.offset',['name'=>'offset'])
                @endif
                <label>Uzasadnienie<input name="reason" maxlength="250" @required(in_array($action,['changes','legal','pause','archive','reopen','note'],true))></label>
                <x-ui.button type="submit">{{ $label }}</x-ui.button>
            </form>
        </details>
    @endforeach
@endforeach
