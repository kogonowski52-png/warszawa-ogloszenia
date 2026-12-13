<?php

namespace Tests\Feature;

use App\Modules\Core\InstallationProfile;
use InvalidArgumentException;
use Tests\TestCase;

final class InstallationProfileTest extends TestCase
{
    public function test_installation_resolves_root_and_subdirectory_from_private_url(): void
    {
        foreach (['https://market.example.test' => '', 'https://market.example.test/ogloszenia' => '/ogloszenia'] as $url => $path) {
            config(['app.url' => $url]);
            $profile = InstallationProfile::configured();
            $this->assertSame('market.example.test', $profile->host);
            $this->assertSame($path, $profile->basePath);
        }
    }

    public function test_installation_url_rejects_noncanonical_configuration(): void
    {
        config(['app.url' => 'https://market.example.test/ogloszenia?variant=dev']);
        $this->expectException(InvalidArgumentException::class);
        InstallationProfile::configured();
    }
}
