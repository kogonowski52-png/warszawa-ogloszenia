@if($companies->isNotEmpty() || $jobs->isNotEmpty())
    <div @class(['premium-local-business','premium-local-pair'=>$companies->isNotEmpty() && $jobs->isNotEmpty()])>
        @if($companies->isNotEmpty())
            <section aria-labelledby="featured-companies">
                <header class="premium-section-head">
                    <h2 id="featured-companies"><x-ui.icon name="building" /> {{ $block['heading'] ?? 'Polecane firmy i specjaliści' }}</h2>
                    <a class="text-link" href="{{ route('companies.index') }}">Zobacz katalog firm <x-ui.icon name="arrow" :size="16" /></a>
                </header>
                <div class="premium-companies">
                    @foreach($companies as $company)
                        @php
                            $media = $companyMedia->get($company->id, collect());
                            $cover = $media->firstWhere('kind','cover') ?? $media->firstWhere('kind','entry');
                            $logo = $media->firstWhere('kind','logo');
                            $promoted = $companyPromos->get($company->id)['promo'] ?? null;
                            $href = $promoted ? \App\Modules\Monetization\PromotionAnalytics::url($promoted) : \App\Modules\Companies\CompanyData::url($company);
                            $profile = \App\Modules\Companies\CompanyData::decode($company->public_data);
                            $place = \App\Modules\Companies\CompanyData::locations()[$company->location_id] ?? null;
                        @endphp
                        <article @class(['premium-company','with-photo'=>$cover])
                            @if($promoted) data-mon-view="{{ \App\Modules\Monetization\PromotionAnalytics::impression($promoted) }}" data-mon-csrf="{{ csrf_token() }}" @endif>
                            @if($cover)<img class="premium-company-photo" src="{{ route('companies.image',[$company->public_id,$cover->public_id,'miniatura']) }}" width="260" height="168" alt="" loading="lazy" decoding="async">@endif
                            <div class="premium-company-details">
                                @if($logo)
                                    <img class="premium-company-logo" src="{{ route('companies.image',[$company->public_id,$logo->public_id,'miniatura']) }}" width="32" height="32" alt="" loading="lazy">
                                @else
                                    <span class="premium-company-logo premium-company-icon"><x-ui.icon name="building" :size="20" /></span>
                                @endif
                                <h3><a href="{{ $href }}" @if($promoted)rel="sponsored"@endif>{{ $company->name }}</a></h3>
                                @if(!empty($profile['tagline']))<p>{{ $profile['tagline'] }}</p>@endif
                                @if($company->rating_count)
                                    <p class="premium-company-rating"><x-ui.icon name="star" :size="15" /> <strong>{{ number_format($company->rating_total / $company->rating_count, 1, ',', '') }}</strong><span>({{ $company->rating_count }} opinii)</span></p>
                                @endif
                                @if($place)<p class="premium-company-place"><x-ui.icon name="pin" :size="14" /> {{ $place }}</p>@endif
                                @if($company->verified_until && $company->verified_until > now()->toDateTimeString())<span class="premium-company-badge">Zweryfikowana firma</span>@endif
                                @if($promoted)<span class="premium-company-badge">Promowana</span>@endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
        @if($jobs->isNotEmpty())
            <section aria-labelledby="home-jobs">
                <header class="premium-section-head">
                    <h2 id="home-jobs"><x-ui.icon name="clipboard" /> {{ $block['heading'] ?? 'Aktualne zlecenia' }}</h2>
                    <a class="text-link" href="{{ route('jobs.index') }}">Zobacz wszystkie zlecenia <x-ui.icon name="arrow" :size="16" /></a>
                </header>
                <div class="premium-jobs">
                    @foreach($jobs as $item)
                        @php($jobData = \App\Modules\ServiceRequests\RequestData::class)
                        <article class="premium-job">
                            <span class="premium-job-icon"><x-ui.icon :name="match($item->category_slug) {
                                'elektrycy', 'klimatyzacja' => 'bolt',
                                'budownictwo-i-remonty', 'malowanie-scian', 'hydraulicy' => 'tools',
                                'dom-i-ogrod', 'ogrody' => 'leaf',
                                default => 'clipboard',
                            }" :size="23" /></span>
                            <div>
                                <h3><a href="{{ $jobData::url($item) }}">{{ $item->title }}</a></h3>
                                <p>{{ $item->remote_work ? 'Zdalnie' : $item->location_name }}
                                    @if($item->budget_public_low !== null || $item->budget_public_high !== null)
                                        <span> · Budżet {{ $jobData::price($item->budget_mode, $item->budget_public_low, $item->budget_public_high) }}</span>
                                    @endif
                                </p>
                            </div>
                            <time datetime="{{ \Illuminate\Support\Carbon::parse($item->closes_at)->toAtomString() }}">
                                Do {{ \Illuminate\Support\Carbon::parse($item->closes_at)->setTimezone(config('portal.display_timezone'))->locale('pl')->isoFormat('D MMM') }}
                            </time>
                            <x-ui.icon name="chevron" :size="15" />
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endif
