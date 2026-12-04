<x-layouts.account title="Dostęp do kontaktu" focus-mode>
    <div class="jobs-flow">
        <a class="text-link" href="{{ route('jobs.business.offer',[$site->public_id,$job->public_id]) }}">Wróć do oferty</a>
        <section class="panel jobs-content"><h2>{{ $job->title }}</h2>
            @if(!$unlocked)
                <p>Klient udostępnił dane firmie {{ $site->name }}. Uruchomienie dostępu podlega aktualnej polityce przydziałów.</p>
                <ul class="jobs-history">@foreach($fields as $field)<li>{{ \App\Modules\ServiceRequests\RequestData::CONTACT[$field] }}</li>@endforeach</ul>
                <form class="jobs-form" method="post" action="{{ route('jobs.business.unlock',[$site->public_id,$job->public_id]) }}">@csrf
                    <label class="jobs-check"><input type="checkbox" name="confirmed" value="1" required> Potwierdzam użycie uprawnienia i wykorzystanie danych wyłącznie w tym zleceniu.</label>
                    <x-ui.button type="submit">Uzyskaj dostęp</x-ui.button>
                </form>
            @else
                <dl class="jobs-facts">@foreach($data as $name=>$value)<div><dt>{{ \App\Modules\ServiceRequests\RequestData::CONTACT[$name] }}</dt><dd>{{ $value }}</dd></div>@endforeach</dl>
                @if($photos->isNotEmpty())<div class="jobs-photo-controls">@foreach($photos as $photo)<a href="{{ route('jobs.business.contact.image',[$site->public_id,$job->public_id,$photo->public_id,1280]) }}"><img src="{{ route('jobs.business.contact.image',[$site->public_id,$job->public_id,$photo->public_id,240]) }}" width="240" height="145" alt="Udostępnione zdjęcie {{ $loop->iteration }}"></a>@endforeach</div>@endif
                <details><summary>Zgłoś problem z kontaktem</summary>
                    <form method="post" class="jobs-form" action="{{ route('jobs.business.case',[$site->public_id,$job->public_id]) }}">@csrf<input type="hidden" name="kind" value="contact">
                        <label class="jobs-field">Powód reklamacji<textarea name="reason" required minlength="8" maxlength="900"></textarea></label><x-ui.button secondary type="submit">Zgłoś reklamację</x-ui.button>
                    </form>
                </details>
            @endif
        </section>
    </div>
</x-layouts.account>
