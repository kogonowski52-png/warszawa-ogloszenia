<div class="cms-market-grid">
    @foreach([['Ogłoszenia',$market['listings'],fn($value)=>$value->url(),'title'],['Firmy',$market['companies'],\App\Modules\Companies\CompanyData::url(...),'name'],['Zlecenia',$market['requests'],\App\Modules\ServiceRequests\RequestData::url(...),'title']] as [$label,$items,$destination,$field])
        @if($items->isNotEmpty())
            <div class="cms-market-box">
                <h3>{{ $label }}</h3>
                <ul>@foreach($items->take(5) as $item)<li><a href="{{ $destination($item) }}">{{ $item->{$field} }} <x-ui.icon name="arrow" :size="15" /></a></li>@endforeach</ul>
            </div>
        @endif
    @endforeach
</div>
