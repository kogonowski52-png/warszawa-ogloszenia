@php
    $adShown = false;
    $headings = collect($body['blocks'])->filter(fn ($block) => $block['type'] === 'heading');
    $ctaRoutes = ['listing'=>'listings.start','request'=>'jobs.start','companies'=>'companies.index','pricing'=>'monetization.prices','help'=>'support.index'];
@endphp
@if($headings->count() >= 3 && !collect($body['blocks'])->contains('type','toc'))
    @include('cms.toc')
@endif
@foreach($body['blocks'] as $index=>$part)
    @switch($part['type'])
        @case('paragraph') <p class="cms-paragraph">{{ $part['text'] }}</p> @break
        @case('heading')
            @if(($part['level'] ?? 2) === 3)<h3 id="sekcja-{{ $index }}">{{ $part['text'] }}</h3>
            @else<h2 id="sekcja-{{ $index }}">{{ $part['text'] }}</h2>@endif @break
        @case('list') <ul class="cms-body-list">@foreach($part['items'] as $line)<li>{{ $line }}</li>@endforeach</ul> @break
        @case('quote') <blockquote>{{ $part['text'] }}@if(!empty($part['caption']))<cite>{{ $part['caption'] }}</cite>@endif</blockquote> @break
        @case('image') @include('cms.image',['picture'=>$media->get($part['media'][0])]) @break
        @case('gallery')
            <div class="cms-image-grid">@foreach($part['media'] as $item) @include('cms.image',['picture'=>$media->get($item)]) @endforeach</div> @break
        @case('table')
            <div class="cms-table-wrap" tabindex="0" role="region" aria-label="{{ $part['caption'] ?? 'Tabela w artykule' }}">
                <table class="cms-table">@if(!empty($part['caption']))<caption>{{ $part['caption'] }}</caption>@endif
                    <thead><tr>@foreach($part['rows'][0] as $cell)<th scope="col">{{ $cell }}</th>@endforeach</tr></thead>
                    <tbody>@foreach(array_slice($part['rows'],1) as $row)<tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>@endforeach</tbody>
                </table>
            </div> @break
        @case('divider') <hr> @break
        @case('info') @case('warning') <aside class="cms-callout cms-{{ $part['type'] }}">{{ $part['text'] }}</aside> @break
        @case('cta')
            @php
                $href = !empty($part['action']) ? route($ctaRoutes[$part['action']]) : \App\Modules\Cms\CmsRead::localUrl($part['url']);
            @endphp
            @if($href)<a class="btn primary" href="{{ $href }}" @if($article->type === 'sponsored') rel="sponsored" @endif>{{ $part['text'] }} <x-ui.icon name="arrow" /></a>@endif @break
        @case('company') @case('listing') @case('request')
            @php
                $key = ['company'=>'companies','listing'=>'listings','request'=>'requests'][$part['type']];
                $record = $market[$key]->get($part['reference']);
                $destination = $record ? match($part['type']) {
                    'listing' => $record->url(),
                    'company' => \App\Modules\Companies\CompanyData::url($record),
                    default => \App\Modules\ServiceRequests\RequestData::url($record),
                } : null;
            @endphp
            @if($destination)<a class="cms-reference" href="{{ $destination }}" @if($article->type === 'sponsored') rel="sponsored" @endif>{{ $record->title ?? $record->name }} <x-ui.icon name="arrow" /></a>@endif @break
        @case('related') @include('cms.market') @break
        @case('video')
            @php
                $video = ($part['provider'] === 'youtube' ? 'https://www.youtube-nocookie.com/embed/' : 'https://player.vimeo.com/video/').$part['video_id'];
            @endphp
            @if(!$preview)<div class="cms-video" data-cms-video="{{ $video }}"><button class="btn secondary" type="button">{{ $part['caption'] ?? 'Odtwórz film' }}</button></div>
            @else<p class="cms-callout">Film · {{ $part['caption'] ?? $part['provider'] }}</p>@endif @break
        @case('toc') @include('cms.toc') @break
        @case('faq') <section class="cms-faq" aria-label="Pytania i odpowiedzi">@foreach(array_chunk($part['items'],2) as [$question,$answer])<details><summary>{{ $question }}</summary><p>{{ $answer }}</p></details>@endforeach</section> @break
        @case('ad')
            @if($ads && !$adShown)
                <x-ui.ad-slot :placement="$article->section === 'poradniki' ? 'cms-guide-inline' : 'cms-article-inline'" :context="$adContext" />
                @php($adShown = true)
            @endif @break
        @case('sponsor')
            @if($article->type === 'sponsored')<aside class="cms-callout"><strong>Materiał reklamowy</strong> {{ $sponsor }}</aside>@endif @break
    @endswitch
@endforeach
@if($ads && !$adShown)
    <x-ui.ad-slot :placement="$article->section === 'poradniki' ? 'cms-guide-inline' : 'cms-article-inline'" :context="$adContext" />
@endif
