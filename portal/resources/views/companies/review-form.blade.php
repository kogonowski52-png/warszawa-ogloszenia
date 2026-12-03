<x-layouts.account title="Twoja opinia" focus-mode>
    <section class="panel account-panel company-form"><h2>{{ $site->name }}</h2>
        @if($review)<p class="meta">Stan · {{ \App\Modules\Companies\CompanyReviews::STATES[$review->state] }}</p>@endif
        <p class="meta">Opublikowana opinia zawiera nazwę wyświetlaną Twojego konta. <a class="text-link" href="{{ route('companies.policy') }}">Sprawdź zasady opinii</a>.</p>
        <form class="account-form" method="post" action="{{ route('companies.review.save',$site->public_id) }}">@csrf
            <fieldset class="company-stars"><legend>Ocena ogólna</legend>
                @for($i=1;$i<=5;$i++)<label><input type="radio" name="rating" value="{{ $i }}" required @checked((int)old('rating',$review->rating ?? 0)===$i)> {{ $i }} ★</label>@endfor
            </fieldset>
            <x-ui.field name="body" type="textarea" label="Opisz swoje doświadczenie" :value="$review->body ?? ''" required minlength="20" maxlength="2500" />
            <div class="company-form-grid">@foreach(\App\Modules\Companies\CompanyReviews::SCORES as $key=>$label)
                <label>{{ $label }}<select name="scores[{{ $key }}]"><option value="">Opcjonalnie</option>
                    @for($i=1;$i<=5;$i++)<option value="{{ $i }}" @selected((int)old('scores.'.$key,$scores[$key]??0)===$i)>{{ $i }}</option>@endfor
                </select></label>
            @endforeach</div>
            <label class="operation-confirm"><input type="checkbox" name="experience" value="1" required> Opisuję własne doświadczenie z firmą.</label>
            <div class="wizard-actions"><x-ui.button type="submit">Zapisz opinię</x-ui.button><a class="text-link" href="{{ \App\Modules\Companies\CompanyData::url($site) }}#opinie">Wróć do opinii</a></div>
        </form>
    </section>
    @if($review && $review->state === 'pending')
        <section class="panel account-panel company-form"><h2>Zdjęcia realizacji</h2>
            <form class="account-form" method="post" enctype="multipart/form-data" action="{{ route('companies.review.upload',$site->public_id) }}">@csrf
                <input type="hidden" name="review" value="{{ $review->public_id }}">
                <label>Zdjęcie<input type="file" name="image" accept="image/jpeg,image/png,image/webp" required></label>
                <label class="operation-confirm"><input type="checkbox" name="rights" value="1" required> Mam prawo do publikacji i zdjęcie nie ujawnia danych osoby trzeciej.</label>
                <x-ui.button type="submit" secondary>Dodaj zdjęcie</x-ui.button>
            </form>
            <ul class="company-link-list">@foreach($assets as $asset)<li class="company-asset-row">
                <img src="{{ route('companies.review.image',[$site->public_id,$asset->public_id,'miniatura']) }}" width="90" height="65" alt="Załączone zdjęcie">
                <form method="post" action="{{ route('companies.review.image.delete',[$site->public_id,$asset->public_id]) }}">@csrf @method('DELETE')
                    <button class="text-link" type="submit">Usuń zdjęcie</button></form></li>@endforeach</ul>
        </section>
    @endif
    @if($review && in_array($review->state,['hidden','rejected'],true))
        <a class="btn secondary" href="{{ route('companies.report',[$site->public_id,'kind'=>'review_appeal','review'=>$review->public_id]) }}">Odwołaj się od decyzji</a>
    @endif
    @if($history->isNotEmpty())<section class="panel account-panel"><h2>Historia zmian</h2><ul class="company-link-list">
        @foreach($history as $item)<li><time>{{ \App\Modules\Messaging\MessageViews::time($item->created_at) }}</time> · {{ ['edit'=>'Edycja opinii','create'=>'Utworzenie opinii','publish'=>'Publikacja','reject'=>'Odrzucenie','hide'=>'Ukrycie','answer_submitted'=>'Odpowiedź firmy w moderacji','accept_answer'=>'Opublikowana odpowiedź','reject_answer'=>'Odrzucona odpowiedź'][$item->action] ?? $item->action }}</li>@endforeach
    </ul></section>@endif
</x-layouts.account>
