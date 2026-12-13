<x-layouts.public :title="'Ogłoszenia z '.$installation->cityGenitive" :canonical="rtrim(route('home'), '/').'/'" body-class="premium-home">
    @include('market.premium.hero')
    <div class="wrap premium-market">
        <x-ui.form-feedback />
        @foreach(array_intersect($appearance['sections'], array_keys(\App\Modules\Core\Appearance::SECTIONS)) as $section)
            @include('market.premium.'.$section)
        @endforeach
        <x-ui.ad-slot placement="home" />
        <x-ui.ad-slot placement="home-mobile" />
        <x-ui.ad-slot placement="home-between" />
        <x-ui.ad-slot placement="home-local" />
    </div>
</x-layouts.public>
