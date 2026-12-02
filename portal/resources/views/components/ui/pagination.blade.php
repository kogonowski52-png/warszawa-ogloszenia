@if ($paginator->hasPages())
    <nav class="pager" aria-label="Paginacja">
        @if ($paginator->previousPageUrl())<x-ui.button :href="$paginator->previousPageUrl()" secondary>Poprzednia</x-ui.button>@endif
        <span>Strona {{ $paginator->currentPage() }}</span>
        @if ($paginator->nextPageUrl())<x-ui.button :href="$paginator->nextPageUrl()" secondary>Następna</x-ui.button>@endif
    </nav>
@endif
