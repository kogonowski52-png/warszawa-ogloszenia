<nav aria-label="Panel firmy" class="company-business-nav">
    <a href="{{ route('business.index') }}">Moje firmy</a>
    <a href="{{ route('business.dashboard',$site->public_id) }}" @if(request()->routeIs('business.dashboard')) aria-current="page" @endif>Pulpit</a>
    @foreach([
        'profile'=>['business.wizard',[$site->public_id,1],'Wizytówka'],
        'services'=>['business.entries',[$site->public_id,'service'],'Usługi'],
        'portfolio'=>['business.entries',[$site->public_id,'project'],'Portfolio'],
        'listings'=>['business.listings',$site->public_id,'Ogłoszenia'],
        'messages'=>['business.inbox',$site->public_id,'Skrzynka firmowa'],
        'reviews'=>['business.reviews',$site->public_id,'Opinie'],
        'team'=>['business.team',$site->public_id,'Zespół'],
        'ownership'=>['business.verification',$site->public_id,'Weryfikacja'],
        'statistics'=>['business.statistics',$site->public_id,'Statystyki'],
    ] as $cap=>[$route,$args,$name])
        @if(in_array($cap,$capabilities,true) || ($cap==='messages' && in_array('inquiries',$capabilities,true)))<a href="{{ route($route,$args) }}" @if(request()->routeIs($route) && $route!=='business.entries')aria-current="page"@endif>{{ $name }}</a>@endif
    @endforeach
    @if(array_intersect($capabilities,['job_offers','lead_access','statistics']) !== [])<a href="{{ route('jobs.business.index',$site->public_id) }}" @if(request()->routeIs('jobs.business.*')) aria-current="page" @endif>Zlecenia dla firmy</a>@endif
    @if($site->state === 'published')<a href="{{ \App\Modules\Companies\CompanyData::url($site) }}">Zobacz publiczną wizytówkę</a>@endif
</nav>
