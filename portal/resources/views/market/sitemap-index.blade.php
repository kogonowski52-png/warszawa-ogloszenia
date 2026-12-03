<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  @if($includeListingBase ?? true)<sitemap><loc>{{ route('listing.sitemap.base') }}</loc></sitemap>@endif
  @foreach($maps as $map)<sitemap><loc>{{ $map }}</loc></sitemap>@endforeach
</sitemapindex>
