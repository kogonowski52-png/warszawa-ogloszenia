<div class="company-assets"><h3>{{ $heading }}</h3>
    <form method="post" action="{{ route('business.image.upload',$site->public_id) }}" enctype="multipart/form-data" class="account-form">
        @csrf<input type="hidden" name="kind" value="{{ $kind }}">
        @if($target)<input type="hidden" name="target" value="{{ $target }}">@endif
        <label>Plik · {{ $heading }}<input type="file" name="image" required accept="image/jpeg,image/png,image/webp"></label>
        @if(in_array($kind,['entry','gallery'],true))<label>Rola zdjęcia<select name="label"><option value="other">Dodatkowe</option><option value="main">Główne</option><option value="before">Przed</option><option value="after">Po</option></select></label>@endif
        <label class="operation-confirm"><input type="checkbox" name="rights" value="1" required> Mam prawo do publikacji i zdjęcie nie ujawnia danych klientów.</label>
        <x-ui.button type="submit" secondary>Dodaj zdjęcie · {{ $heading }}</x-ui.button>
    </form>
    @foreach($assets as $file)
        <div class="company-asset-row"><a href="{{ route('business.image',[$site->public_id,$file->public_id,'podglad']) }}">
            <img src="{{ route('business.image',[$site->public_id,$file->public_id,'miniatura']) }}" width="90" height="65" alt="{{ $heading }} · zdjęcie {{ $loop->iteration }}"></a>
            <form method="post" class="company-inline-form" action="{{ route('business.image.change',[$site->public_id,$file->public_id]) }}">@csrf
                @if(in_array($kind,['entry','gallery'],true))
                    <label>Pozycja zdjęcia<input type="number" name="position" min="0" max="1000" value="{{ $file->position }}"></label>
                    <label>Rola<select name="label">@foreach(['other'=>'Dodatkowe','main'=>'Główne','before'=>'Przed','after'=>'Po'] as $key=>$label)
                        <option value="{{ $key }}" @selected($file->label===$key)>{{ $label }}</option>
                    @endforeach</select></label>
                    <button class="btn secondary" name="action" value="arrange">Zapisz ustawienie</button>
                @endif
                <button class="text-link" name="action" value="remove">Usuń zdjęcie</button>
            </form>
        </div>
    @endforeach
</div>
