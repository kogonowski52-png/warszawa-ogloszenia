<x-layouts.admin title="Ustawienia komunikacji">
    @include('admin.communications.links')
    <section class="panel account-panel"><h2>Polling, załączniki i retencja</h2>
        <form method="post" action="{{ route('admin.communications.save') }}" class="account-form">@csrf
            <div class="input-grid message-admin-grid">@foreach($definitions as $key=>[$default,$min,$max,$label])
                <x-ui.field :name="$key" :id="$key" :label="$label" type="number" :value="$settings[$key]" :min="$min" :max="$max" required />
            @endforeach</div><x-ui.button type="submit">Zapisz limity</x-ui.button>
        </form>
    </section>
    <section class="panel account-panel"><h2>Szablony poczty</h2>
        <p class="meta">Temat i bezpieczna treść tekstowa. Logo i odnośnik dodaje portal.</p>
        @foreach($types as $type)
            @php($template = $templates->get($type->value))
            <details class="message-template"><summary>{{ $type->title() }}</summary>
                <form method="post" action="{{ route('admin.communications.template') }}" class="account-form">@csrf<input type="hidden" name="type" value="{{ $type->value }}">
                    <x-ui.field name="heading" :id="'subject-'.$type->value" label="Temat" :value="$template?->heading ?? $type->title()" maxlength="100" required />
                    <x-ui.field name="body" :id="'mail-'.$type->value" type="textarea" label="Treść" :value="$template?->body" maxlength="700" required />
                    <x-ui.button type="submit" secondary>Zapisz szablon</x-ui.button>
                </form>
            </details>
        @endforeach
    </section>
</x-layouts.admin>
