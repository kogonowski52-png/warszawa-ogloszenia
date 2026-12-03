<x-layouts.admin title="Ustawienia giełdy">
    <div class="jobs-flow">@include('jobs.admin.nav')
        <section class="panel jobs-content"><h2>Polityka dostępu i dopasowań</h2>
            <form class="jobs-form" method="post" action="{{ route('jobs.admin.configure') }}">@csrf
                <div class="jobs-field-grid">
                    @foreach(['answer_mode'=>'Złożenie oferty','contact_mode'=>'Udostępnienie kontaktu'] as $name=>$title)
                        <label class="jobs-field">{{ $title }}<select name="{{ $name }}">
                            @foreach(\App\Modules\ServiceRequests\LeadAccess::MODES as $value=>$label)
                                @if(!($name==='answer_mode' && $value==='paid_contact') && !($name==='contact_mode' && $value==='paid_answer')) <option value="{{ $value }}" @selected($options[$name]===$value)>{{ $label }}</option> @endif
                            @endforeach
                        </select></label>
                    @endforeach
                    @foreach(['free_quota'=>'Miesięczny przydział','max_offers'=>'Maksymalna liczba ofert','request_days'=>'Czas otwarcia w dniach',
                        'max_images'=>'Zdjęcia na zlecenie','image_kib'=>'Limit pliku w KiB','max_alerts'=>'Limit alertów i zaproszeń',
                        'minimum_match'=>'Minimalny wynik dopasowania','contact_days'=>'Ważność udostępnienia w dniach'] as $name=>$label)
                        <label class="jobs-field">{{ $label }}<input type="number" min="0" name="{{ $name }}" value="{{ $options[$name] }}" required></label>
                    @endforeach
                </div>
                <x-ui.button type="submit">Zapisz ustawienia</x-ui.button>
            </form>
        </section>
        <section class="panel jobs-content"><h2>Formularze branżowe</h2>
            <form class="jobs-sort" method="get" action="{{ route('jobs.admin.settings') }}"><label class="jobs-field">Kategoria<select name="category">@foreach($categories as $category)<option value="{{ $category->id }}" @selected($selected?->id===$category->id)>{{ $category->name }}</option>@endforeach</select></label><x-ui.button secondary type="submit">Otwórz kategorię</x-ui.button></form>
            @if($selected)
            <form class="jobs-form" method="post" action="{{ route('jobs.admin.form') }}">@csrf
                <input type="hidden" name="category_id" value="{{ $selected->id }}">
                <input type="hidden" name="enabled" value="0"><label class="jobs-check"><input type="checkbox" name="enabled" value="1" @checked($setting->enabled ?? true)> Kategoria dostępna w kreatorze</label>
                <label class="jobs-field">Formularz bazowy<select name="form_code"><option value="">Odziedzicz ustawienia</option>@foreach($forms as $form)<option value="{{ $form->code }}" @selected($setting?->form_code===$form->code)>{{ $form->name }}</option>@endforeach</select></label>
                <label class="jobs-field">Pola lokalne (JSON)<textarea name="fields" maxlength="20000" rows="7">{{ old('fields',$setting?->fields) }}</textarea></label>
                <x-ui.button type="submit">Zapisz formularz</x-ui.button>
            </form>
            @endif
        </section>
        <section class="panel jobs-content"><h2>Cennik przyszłych produktów</h2><p class="meta">Propozycje do zatwierdzenia przed sprzedażą. Zmiana cen nie uruchamia pobierania opłat.</p>
            @foreach($products as $item)<details><summary>{{ $item->name }} · {{ \App\Modules\Listings\ListingPrice::format($item->price_grosze) }}</summary>
                <form class="jobs-form" method="post" action="{{ route('jobs.admin.product',$item->code) }}">@csrf
                    <div class="jobs-field-grid">
                        <label class="jobs-field">Jednostki<input name="units" type="number" min="1" value="{{ $item->units }}" required></label>
                        <label class="jobs-field">Cena (gr)<input name="price_grosze" type="number" min="0" value="{{ $item->price_grosze }}" required></label>
                        <label class="jobs-field">Górna cena (gr)<input name="max_price_grosze" type="number" min="0" value="{{ $item->max_price_grosze }}"></label>
                        <label class="jobs-field">Ważność w dniach<input name="validity_days" type="number" min="1" value="{{ $item->validity_days }}"></label>
                    </div><x-ui.button secondary type="submit">Zapisz cenę</x-ui.button>
                </form>
            </details>@endforeach
        </section>
    </div>
</x-layouts.admin>
