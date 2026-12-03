@if($pages->previousPageUrl() || $pages->nextPageUrl())
    <nav class="pager" aria-label="Paginacja">
        @if($pages->previousPageUrl())<x-ui.button :href="$pages->previousPageUrl()" secondary>Wcześniejsza strona</x-ui.button>@endif
        @if($pages->nextPageUrl())<x-ui.button :href="$pages->nextPageUrl()" secondary>Kolejna strona</x-ui.button>@endif
    </nav>
@endif
