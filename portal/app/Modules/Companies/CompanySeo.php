<?php

namespace App\Modules\Companies;

use App\Modules\Core\InstallationProfile;
use Illuminate\Support\Collection;
use stdClass;

final class CompanySeo
{
    /** @param array<string,mixed> $data
     * @param  Collection<int,stdClass>  $services
     * @param  array<int,string>  $locations
     * @return array<string,mixed>
     */
    public static function profile(stdClass $site, array $data, ?stdClass $cover, Collection $services, array $locations): array
    {
        $url = CompanyData::url($site);
        $business = ['@type' => ! empty($data['address']) ? 'LocalBusiness' : 'Organization', '@id' => $url.'#firma', 'name' => $site->name,
            'description' => $data['description'] ?? '', 'url' => $url, 'areaServed' => $locations[$site->location_id] ?? InstallationProfile::current()->city,
            'telephone' => $data['phone'] ?? null, 'email' => $data['email'] ?? null, 'sameAs' => array_values(array_filter([$data['website'] ?? null, $data['social'] ?? null]))];
        if (! empty($data['address'])) {
            $business['address'] = ['@type' => 'PostalAddress', 'streetAddress' => $data['address'],
                'addressLocality' => $locations[$site->location_id] ?? null, 'addressCountry' => 'PL'];
        }
        if ($cover) {
            $business['image'] = route('companies.image', [$site->public_id, $cover->public_id, 'podglad']);
        }
        $week = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        $hours = [];
        foreach ($data['weekly'] ?? [] as $day => $times) {
            foreach ($times as [$start, $end]) {
                $hours[] = ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => $week[$day - 1],
                    'opens' => sprintf('%02d:%02d', intdiv($start, 60), $start % 60), 'closes' => sprintf('%02d:%02d', intdiv($end, 60), $end % 60)];
            }
        }
        if ($hours !== [] && ($data['hours_mode'] ?? null) === 'schedule') {
            $business['openingHoursSpecification'] = $hours;
        }
        if ($services->isNotEmpty()) {
            $business['hasOfferCatalog'] = ['@type' => 'OfferCatalog', 'name' => 'Usługi', 'itemListElement' => $services->take(30)->map(
                static fn ($service) => ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => CompanyData::decode($service->public_data)['title'],
                    'url' => route('companies.detail', [CompanyData::slug($site), $service->public_id])]])->values()->all()];
        }
        $breadcrumbs = ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Katalog firm', 'item' => route('companies.index')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $site->name, 'item' => $url],
        ]];

        return ['@context' => 'https://schema.org', '@graph' => [array_filter($business, static fn ($value) => $value !== null && $value !== []), $breadcrumbs]];
    }
}
