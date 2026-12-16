<x-layouts.public :title="$brief->subject" noindex>
<div class="wrap cms-page"><x-ui.breadcrumb :label="$brief->subject" :parents="['Artykuły sponsorowane'=>route('cms.commercial.index')]" />
    <header class="cms-masthead"><div><h1>{{ $brief->subject }}</h1><p>{{ $product->name }} · {{ \App\Modules\Advertising\SponsoredBriefs::STATES[$brief->state] }}</p></div></header>
    <x-ui.form-feedback />
    <div class="cms-admin-columns">
        <section class="panel cms-form">
            <h2>Zgłoszony materiał</h2><p>{{ $brief->instructions }}</p>
            @if($brief->preferred_at)<p>Preferowany termin {{ \App\Modules\Advertising\Ads::warsaw($brief->preferred_at) }}</p>@endif
            @if($photos->isNotEmpty())<div class="cms-image-grid">@foreach($photos as $photo)<figure class="cms-figure">
                <img src="{{ route('cms.commercial.photo',[$brief->public_id,$photo->public_id]) }}" alt="{{ $photo->alt_text }}"><figcaption>{{ $photo->label }}</figcaption></figure>@endforeach</div>@endif
            @if($brief->state === 'draft')
                <form method="post" class="cms-form" enctype="multipart/form-data" action="{{ route('cms.commercial.upload',$brief->public_id) }}">@csrf
                    <label>Zdjęcie<input type="file" name="image" required accept="image/png,image/jpeg,image/webp"></label>
                    <label>Podpis<input name="label" maxlength="120" required></label>
                    <label>Tekst alternatywny<input name="alt_text" maxlength="160" required></label>
                    <label>Autor zdjęcia<input name="credit" maxlength="150"></label>
                    <label>Licencja i prawo do użycia<input name="licence" maxlength="250" required></label>
                    <x-ui.button type="submit" secondary>Dodaj zdjęcie</x-ui.button>
                </form>
            @endif
        </section>
        <section class="panel cms-form">
            <h2>Status i raport</h2>
            @if($brief->state === 'draft')
                <form method="post" class="cms-form" action="{{ route('cms.commercial.submit',$brief->public_id) }}">@csrf
                    @if(\App\Modules\Finance\Finance::decode($product->delivery)['banner'] ?? false)<label>Identyfikator kampanii banerowej<input name="campaign" maxlength="26" required></label>@endif
                    <label><span><input type="checkbox" name="terms" value="1" required> Akceptuję warunki pakietu i potwierdzam prawa do zgłoszonej treści.</span></label>
                    <x-ui.button type="submit">Wyślij do redakcji</x-ui.button>
                </form>
            @endif
            @if($buy)<form method="post" action="{{ route('finance.cart.add') }}">@csrf
                <input type="hidden" name="sku" value="{{ $product->sku }}"><input type="hidden" name="target" value="{{ $brief->public_id }}"><input type="hidden" name="quantity" value="1">
                <x-ui.button type="submit">Przejdź do koszyka testowego</x-ui.button>
            </form>@endif
            @if($order)<a class="text-link" href="{{ route('finance.order',$order->public_id) }}">Zamówienie · {{ \App\Modules\Finance\ShopController::STATES[$order->status] ?? $order->status }}</a>@endif
            @if($published)<a class="text-link" href="{{ \App\Modules\Cms\CmsRead::url($published) }}">Otwórz opublikowany materiał</a>@endif
            <ul class="cms-records">@forelse($report as $event)<li>{{ \App\Modules\Advertising\Ads::warsaw($event->created_at) }} · {{ [
                'workflow.publish'=>'Publikacja','workflow.cron'=>'Publikacja z harmonogramu','workflow.pause'=>'Wstrzymanie','workflow.archive'=>'Archiwizacja'][$event->action] }}</li>
                @empty<li>Raport będzie dostępny po pierwszej publikacji.</li>@endforelse</ul>
        </section>
    </div>
</div>
</x-layouts.public>
