@props(['title', 'description', 'href' => null, 'action' => ''])
<div class="empty">
    <span class="empty-icon"><x-ui.icon name="search" :size="26" /></span>
    <h2>{{ $title }}</h2>
    <p>{{ $description }}</p>
    @if($href)<x-ui.button :href="$href" secondary>{{ $action }}</x-ui.button>@endif
</div>
