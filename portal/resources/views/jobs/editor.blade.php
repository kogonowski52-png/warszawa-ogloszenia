@php
    $steps = \App\Modules\ServiceRequests\RequestForms::STEPS;
    $value = static fn($key,$fallback=null) => old($key,$data[$key] ?? $fallback);
@endphp
<x-layouts.public :title="$steps[$step].' · Nowe zlecenie'" noindex>
    <div class="wrap jobs-page jobs-wizard-page">
        <x-ui.breadcrumb label="Nowe zlecenie" :parents="['Giełda zleceń'=>route('jobs.index')]" />
        <header class="jobs-section-head"><div><h1>Nowe zlecenie</h1><p class="meta">Krok {{ $step }} z {{ count($steps) }}</p></div></header>
        <div class="jobs-wizard">
            <aside class="panel jobs-steps" aria-label="Kroki kreatora">
                <progress value="{{ $step }}" max="10" aria-label="Postęp kreatora">{{ $step }} z 10</progress>
                <ol>
                    @foreach($steps as $number=>$label)
                        <li @class(['current'=>$number===$step,'past'=>$number<$step])>
                            @if($number < $step)<a href="{{ route('jobs.editor',[$job->public_id,$number]) }}"><span>{{ $number }}</span>{{ $label }}</a>
                            @else<div @if($number===$step) aria-current="step" @endif><span>{{ $number }}</span>{{ $label }}</div>@endif
                        </li>
                    @endforeach
                </ol>
            </aside>
            <section class="panel jobs-content jobs-wizard-panel">
                <div class="jobs-section-head"><h2>{{ $steps[$step] }}</h2>
                    @if($step>1)<a class="text-link" href="{{ route('jobs.editor',[$job->public_id,$step-1]) }}"><x-ui.icon name="back" :size="16" /> Poprzedni krok</a>@endif
                </div>
                <x-ui.form-feedback />
                @if($step === 5)
                    <p>Dodaj zdjęcia lub załączniki w formacie JPG, PNG lub WebP. Portal usuwa metadane obrazów.</p>
                    <form method="post" class="jobs-form" enctype="multipart/form-data" data-job-upload action="{{ route('jobs.upload',$job->public_id) }}">
                        @csrf <input type="hidden" name="upload_key" value="{{ $key }}">
                        <label class="jobs-drop" data-job-drop><x-ui.icon name="image" :size="26" /><span>Wybierz lub przeciągnij zdjęcia</span><input name="images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple required></label>
                        <label class="jobs-field">Widoczność zdjęć<select name="private"><option value="1">Prywatny załącznik</option><option value="0">Po zatwierdzeniu publicznie</option></select></label>
                        <label class="jobs-check"><input type="checkbox" name="rights" value="1" required> Mam prawo udostępnić te zdjęcia i wybrałem właściwy poziom widoczności.</label>
                        <progress data-upload-progress max="100" value="0" aria-label="Wysyłanie zdjęć" hidden></progress><p role="status" data-upload-status class="meta"></p>
                        <x-ui.button type="submit" secondary>Dodaj zdjęcia</x-ui.button>
                    </form>
                    @if($photos->isNotEmpty())<div class="jobs-photo-controls">
                        @foreach($photos as $photo)
                            <figure><img loading="lazy" src="{{ route('jobs.draft.image',[$job->public_id,$photo->public_id,240]) }}" alt="Zdjęcie {{ $loop->iteration }}" width="240" height="145">
                                <figcaption class="meta">{{ $photo->private ? 'Prywatne' : 'Do publikacji' }}{{ $photo->cover ? ' · Okładka' : '' }}</figcaption>
                                <form method="post" action="{{ route('jobs.photo.action',[$job->public_id,$photo->public_id]) }}">@csrf
                                    <label class="jobs-field"><span class="sr-only">Zmień zdjęcie {{ $loop->iteration }}</span><select name="action">
                                        <option value="{{ $photo->private ? 'public' : 'private' }}">{{ $photo->private ? 'Zmień na publiczne' : 'Oznacz jako prywatne' }}</option>
                                        @if(!$photo->private)<option value="cover">Ustaw jako okładkę</option>@endif
                                        <option value="up">Przesuń wcześniej</option><option value="down">Przesuń później</option><option value="remove">Usuń</option>
                                    </select></label><x-ui.button secondary type="submit">Zastosuj</x-ui.button>
                                </form>
                            </figure>
                        @endforeach
                    </div>@endif
                    <div class="jobs-actions"><x-ui.button :href="route('jobs.editor',[$job->public_id,6])">Dalej <x-ui.icon name="arrow" :size="16" /></x-ui.button></div>
                @elseif($step === 10)
                    @if(isset($snapshot['title']))<h3>{{ $snapshot['title'] }}</h3>@endif
                    @include('jobs.snapshot',['data'=>$snapshot])
                    <p class="meta">{{ !empty($snapshot['public_listing']) ? 'Po moderacji zlecenie może pojawić się na giełdzie.' : 'Zlecenie będzie dostępne dla zaproszonych firm.' }} Adres, e-mail i telefon pozostają prywatne.</p>
                    @if($canSubmit)
                        <form method="post" action="{{ route($guestPublication ? 'guest.job.submit' : 'jobs.submit',$job->public_id) }}">@csrf <input type="hidden" name="version" value="{{ $job->draft_version }}"><x-ui.button type="submit">Wyślij do moderacji</x-ui.button></form>
                    @elseif($guestPublication)
                        <form method="post" action="{{ route('guest.job.link',$job->public_id) }}">@csrf <x-ui.button type="submit">Wyślij link potwierdzający</x-ui.button></form>
                    @elseif(auth()->check())
                        <x-ui.button :href="route('email.notice')">Potwierdź adres e-mail</x-ui.button>
                    @else
                        <div class="jobs-actions"><x-ui.button :href="route('register')">Utwórz konto</x-ui.button><x-ui.button secondary :href="route('login')">Zaloguj się</x-ui.button></div>
                    @endif
                @else
                    <form class="jobs-form" method="post" data-job-autosave action="{{ route('jobs.save',[$job->public_id,$step]) }}">@csrf
                        <input name="version" type="hidden" value="{{ $job->draft_version }}">
                        @switch($step)
                            @case(1)
                                <div class="jobs-choices">
                                    @foreach($groups as $group)<label><input type="radio" name="service_group" value="{{ $group->id }}" @checked((string)$value('service_group')===(string)$group->id) required><x-ui.icon :name="$group->icon ?: 'grid'" :size="21" /><span>{{ $group->name }}</span></label>@endforeach
                                </div>
                                @break
                            @case(2)
                                <label class="jobs-field">Kategoria lub specjalizacja<select name="category_id" required><option value="">Wybierz kategorię</option>
                                    @foreach($categories as $item)<option value="{{ $item->id }}" @selected((string)$value('category_id')===(string)$item->id)>{{ $item->name }}</option>@endforeach
                                </select></label>
                                @break
                            @case(3)
                                <div class="jobs-field-grid">
                                    @foreach($fields as $name=>$field)
                                        @php($prior = old('parameters.'.$name,$data['parameters'][$name] ?? ''))
                                        <label class="jobs-field">{{ $field['label'] }}
                                            @if(in_array($field['type'],['bool','select'],true))
                                                <select name="parameters[{{ $name }}]" @required(!empty($field['required']))><option value="">Wybierz</option>
                                                    @foreach($field['type']==='bool' ? [0=>'Nie',1=>'Tak'] : array_combine($field['choices'],$field['choices']) as $option=>$label)<option value="{{ $option }}" @selected((string)$prior===(string)$option)>{{ $label }}</option>@endforeach
                                                </select>
                                            @else
                                                <input name="parameters[{{ $name }}]" value="{{ $prior }}" @required(!empty($field['required'])) @if($field['type']==='integer') type="number" min="{{ $field['min'] }}" max="{{ $field['max'] }}" @else maxlength="170" @endif>
                                            @endif
                                        </label>
                                    @endforeach
                                </div>
                                @break
                            @case(4)
                                <label class="jobs-field">Tytuł zlecenia<input name="title" required minlength="8" maxlength="150" value="{{ $value('title') }}" placeholder="np. Montaż ogrodzenia panelowego"></label>
                                <label class="jobs-field">Opis zlecenia<textarea name="description" rows="7" required minlength="35" maxlength="4500" data-job-count>{{ $value('description') }}</textarea></label><div class="jobs-field-note"><span>Opisz zakres prac. Dane kontaktowe dodasz osobno.</span><span data-job-count-value>0 / 4500</span></div>
                                @break
                            @case(6)
                                <label class="jobs-field">Sposób realizacji<select name="remote_work"><option value="0" @selected(!$value('remote_work'))>Na miejscu</option><option value="1" @selected((bool)$value('remote_work'))>Zdalnie</option></select></label>
                                <label class="jobs-field">Dzielnica lub miejscowość<select name="location_id"><option value="">Wybierz lokalizację</option>
                                    @foreach($places as $place)<option value="{{ $place->id }}" @selected((string)$value('location_id')===(string)$place->id)>{{ $place->name }}</option>@endforeach
                                </select></label>
                                <label class="jobs-field">Okolica (pole publiczne)<input name="area_note" maxlength="150" value="{{ $value('area_note') }}" placeholder="np. okolice Parku Szczęśliwickiego"></label>
                                <label class="jobs-field">Dokładny adres prac (pole prywatne)<input name="address" maxlength="220" value="{{ old('address',$contact['address'] ?? '') }}"></label>
                                @break
                            @case(7)
                                <label class="jobs-field">Rodzaj budżetu<select name="budget_mode">@foreach(\App\Modules\ServiceRequests\RequestData::PRICES as $option=>$label)<option value="{{ $option }}" @selected($value('budget_mode','quote')===$option)>{{ $label }}</option>@endforeach</select></label>
                                <div class="jobs-field-grid">
                                    <label class="jobs-field">Kwota lub dolna granica (zł)<input name="budget_from" inputmode="decimal" value="{{ old('budget_from',\App\Modules\Listings\ListingPrice::input($data['budget_low'] ?? null)) }}"></label>
                                    <label class="jobs-field">Górna granica (zł)<input name="budget_to" inputmode="decimal" value="{{ old('budget_to',\App\Modules\Listings\ListingPrice::input($data['budget_high'] ?? null)) }}"></label>
                                </div>
                                <input type="hidden" name="budget_visible" value="0"><label class="jobs-check"><input type="checkbox" name="budget_visible" value="1" @checked((bool)$value('budget_visible'))> Pokaż budżet wykonawcom</label>
                                @break
                            @case(8)
                                <label class="jobs-field">Preferowany termin<select name="schedule">@foreach(\App\Modules\ServiceRequests\RequestData::SCHEDULES as $option=>$label)<option value="{{ $option }}" @selected($value('schedule','agreed')===$option)>{{ $label }}</option>@endforeach</select></label>
                                <div class="jobs-field-grid"><label class="jobs-field">Data rozpoczęcia<input type="date" name="start_on" value="{{ $value('start_on') }}"></label>
                                <label class="jobs-field">Koniec przedziału<input type="date" name="end_on" value="{{ $value('end_on') }}"></label></div>
                                <label class="jobs-field">Przewidywany czas prac<input name="duration" maxlength="90" value="{{ $value('duration') }}" placeholder="np. dwa dni robocze"></label>
                                @break
                            @case(9)
                                <label class="jobs-field">Widoczność zlecenia<select name="public_listing"><option value="1" @selected((bool)$value('public_listing',true))>Publiczna giełda</option><option value="0" @selected(!(bool)$value('public_listing',true))>Tylko zaproszone firmy</option></select></label>
                                <input type="hidden" name="verified_only" value="0"><label class="jobs-check"><input type="checkbox" name="verified_only" value="1" @checked((bool)$value('verified_only'))> Oferty tylko od zweryfikowanych firm</label>
                                <div class="jobs-field-grid">
                                    <label class="jobs-field">Telefon (pole prywatne)<input type="tel" name="phone" maxlength="16" autocomplete="tel" value="{{ old('phone',$contact['phone'] ?? '') }}"></label>
                                    <label class="jobs-field">E-mail (pole prywatne)<input type="email" name="email" maxlength="254" autocomplete="email" value="{{ old('email',$contact['email'] ?? '') }}"></label>
                                </div>
                                <p class="meta">Samodzielnie określisz, której firmie udostępnić dane i w jakim zakresie.</p>
                                @break
                        @endswitch
                        <div class="jobs-actions jobs-wizard-actions"><x-ui.button type="submit">Zapisz i przejdź dalej <x-ui.icon name="arrow" :size="16" /></x-ui.button><span data-save-status role="status" class="meta">Szkic</span></div>
                    </form>
                @endif
            </section>
        </div>
    </div>
</x-layouts.public>
