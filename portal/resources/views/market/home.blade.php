<x-layouts.public :title="'Ogłoszenia z '.$installation->cityGenitive" :canonical="rtrim(route('home'), '/').'/'" :noindex="$preview" body-class="premium-home">
    @if($preview)
        <div class="wrap"><p class="notice">Podgląd konfiguracji portalu. <a class="text-link" href="{{ route('admin.appearance') }}">Wróć do edytora</a></p></div>
    @endif
    @if(isset($appearance['homepage']))
        @include('market.premium.configured-home')
    @else
        @include('market.premium.hero')
    @endif
    <div class="wrap premium-market">
        <x-ui.form-feedback />
        @unless(isset($appearance['homepage']))
            @foreach(array_intersect($appearance['sections'], array_keys(\App\Modules\Core\Appearance::SECTIONS)) as $section)
                @include('market.premium.'.$section)
            @endforeach
            @unless(in_array('recommendations', $appearance['sections'], true))
                @if($sponsored->isNotEmpty()) @include('market.premium.recommendations') @else <x-ui.ad-slot placement="home-side" /> @endif
            @endunless
            @if(! in_array('local-business', $appearance['sections'], true) && $companyPromos->isNotEmpty())
                @include('market.premium.local-business', ['jobs' => collect()])
            @endif
        @endunless
        <x-ui.ad-slot placement="home" />
        <x-ui.ad-slot placement="home-mobile" />
        <x-ui.ad-slot placement="home-between" />
        <x-ui.ad-slot placement="home-local" />
    </div>
</x-layouts.public>
