<x-layouts.admin title="Zgłoszenia pomocy">
    <section class="panel">
        <form class="admin-filters" method="get" action="{{ route('admin.support.index') }}">
            <x-ui.field name="number" label="Numer zgłoszenia" :value="request('number')" maxlength="28" />
            <label>Status <select name="state"><option value="">Wszystkie</option>
                @foreach(\App\Modules\Support\Tickets::STATES as $value => $label)
                    <option value="{{ $value }}" @selected(request('state') === $value)>{{ $label }}</option>
                @endforeach
            </select></label>
            <label>Kategoria <select name="category"><option value="">Wszystkie</option>
                @foreach(\App\Modules\Support\Tickets::CATEGORIES as $value => $label)
                    <option value="{{ $value }}" @selected(request('category') === $value)>{{ $label }}</option>
                @endforeach
            </select></label>
            <label><input type="checkbox" name="mine" value="1" @checked(request()->boolean('mine'))> Moje sprawy</label>
            <x-ui.button type="submit" secondary>Filtruj</x-ui.button>
        </form>
        <ul class="admin-rows">
            @forelse($rows as $row)
                <li><a href="{{ route('admin.support.show', $row->public_id) }}">{{ $row->subject }}</a>
                    <span>{{ \App\Modules\Support\Tickets::number($row->public_id) }} · {{ \App\Modules\Support\Tickets::STATES[$row->state] }} · {{ \App\Modules\Support\Tickets::PRIORITIES[$row->priority] }}</span>
                </li>
            @empty
                <li>Brak spraw spełniających filtry.</li>
            @endforelse
        </ul>
        {{ $rows->links('components.ui.pagination') }}
    </section>
</x-layouts.admin>
