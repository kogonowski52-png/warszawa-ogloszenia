@if(session('notice'))
    <x-ui.notice>{{ session('notice') }}</x-ui.notice>
@endif
@if($errors->any())
    <div class="form-errors" role="alert">
        <p>Sprawdź formularz</p>
        <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
