<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <sitemap><loc>{{ route('listing.sitemap.base') }}</loc></sitemap>
  @foreach($maps as $map)<sitemap><loc>{{ $map }}</loc></sitemap>@endforeach
</sitemapindex>
