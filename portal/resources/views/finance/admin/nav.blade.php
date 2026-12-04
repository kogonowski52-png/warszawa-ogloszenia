<nav class="finance-nav" aria-label="Finanse portalu">
    @can('finance.orders')<a href="{{ route('admin.finance.dashboard', request()->only('mode','month')) }}" @if(request()->routeIs('admin.finance.dashboard')) aria-current="page" @endif>Pulpit</a>@endcan
    @foreach(\App\Modules\Finance\FinanceAdminController::TITLES as $name => $label)
        @can('finance.'.\App\Modules\Finance\FinanceAdminController::ABILITIES[$name])
            <a href="{{ route('admin.finance.section', ['section'=>$name]+request()->only('mode','month')) }}" @if(request()->route('section') === $name) aria-current="page" @endif>{{ $label }}</a>
        @endcan
    @endforeach
</nav>
