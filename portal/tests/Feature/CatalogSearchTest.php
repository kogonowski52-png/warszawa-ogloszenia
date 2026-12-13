<?php

namespace Tests\Feature;

use App\Modules\Catalog\CatalogReference;
use App\Modules\Catalog\CatalogTree;
use App\Modules\Identity\AccountMail;
use App\Modules\Identity\Role;
use App\Modules\Identity\Totp;
use App\Modules\Listings\CategoryRules;
use App\Modules\Listings\Listing;
use App\Modules\Listings\ListingInput;
use App\Modules\Search\MapSettings;
use App\Modules\Search\SavedSearchAlerts;
use App\Modules\Search\SearchCriteria;
use App\Modules\Search\SearchIndex;
use App\Modules\Search\SearchQuery;
use App\Modules\Search\SearchText;
use App\Modules\Users\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class CatalogSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function account(string $label, string $role = 'prywatny'): User
    {
        $account = User::forceCreate(['name' => ucfirst($label), 'email' => $label.'@example.test',
            'password' => 'izolowane-haslo-proby-06', 'email_verified_at' => now(),
            'two_factor_secret' => $role === 'administrator' ? app(Totp::class)->secret() : null]);
        $account->roles()->attach(Role::query()->where('slug', $role)->firstOrFail());

        return $account;
    }

    private function grant(User $account): self
    {
        return $this->actingAs($account)->withSession(['identity.version' => $account->auth_version,
            'identity.factor' => $account->hasPermission('portal-admin'), 'identity.confirmed' => now()->timestamp]);
    }

    private function id(string $table, string $slug): int
    {
        return (int) DB::table($table)->where('slug', $slug)->value('id');
    }

    /** @param array<string,mixed> $values */
    private function listing(User $owner, string $category, string $place, array $values = []): Listing
    {
        $item = Listing::forceCreate($values + ['public_id' => (string) Str::ulid(),
            'owner_id' => $owner->id, 'category_id' => $this->id('categories', $category), 'location_id' => $this->id('locations', $place),
            'title' => 'Sprawdzone mieszkanie przy metrze', 'description' => 'Lokal na wynajem w Warszawie, z wyposażeniem i spokojną okolicą.',
            'parameters' => ['area' => '54', 'rooms' => 2, 'property_heating' => 'city'], 'status' => 'published', 'price_grosze' => 390000,
            'published_at' => now()->subHour(), 'expires_at' => now()->addWeek(), 'slug' => 'sprawdzone-mieszkanie-przy-metrze']);
        if ($item->status === 'published') {
            app(SearchIndex::class)->refresh([$item]);
        }

        return $item;
    }

    public function test_reference_dataset_is_nested_and_seed_preserves_operator_edits(): void
    {
        $tree = app(CatalogTree::class);
        self::assertCount(24, $tree->roots());
        self::assertGreaterThanOrEqual(300, DB::table('categories')->whereNotNull('parent_id')->count());
        self::assertSame(18, DB::table('locations')->where('kind', 'district')->count());
        self::assertGreaterThanOrEqual(100, DB::table('locations')->whereIn('kind', ['town', 'village'])->whereNotNull('registry_id')->count());
        $place = $tree->find('location', 'piaseczno');
        self::assertNotNull($place);
        self::assertCount(4, $tree->path('location', $place->id));
        $category = $this->id('categories', 'uslugi');
        DB::table('categories')->where('id', $category)->update(['name' => 'Usługi zmienione w panelu', 'sort_order' => 123]);
        CatalogReference::seed();
        $this->assertDatabaseHas('categories', ['id' => $category, 'reference_key' => 'uslugi', 'name' => 'Usługi zmienione w panelu', 'sort_order' => 123]);
    }

    public function test_tree_mutations_require_permission_prevent_cycles_and_redirect_old_slugs(): void
    {
        $admin = $this->account('editor', 'administrator');
        $owner = $this->account('visitor');
        $path = route('admin.catalog.save', 'category');
        $values = ['name' => 'Próbna gałąź', 'slug' => 'probna-galaz', 'state' => 'active', 'sort_order' => 70,
            'icon' => 'home', 'ad_policy' => 'restricted', 'seo_indexable' => 1];
        $this->grant($owner)->post($path, $values)->assertForbidden();
        $this->grant($admin)->post($path, $values)->assertRedirect();
        $root = $this->id('categories', 'probna-galaz');
        $this->post($path, array_replace($values, ['parent_id' => $root, 'slug' => 'probny-lisc', 'name' => 'Próbny liść']))->assertRedirect();
        $leaf = $this->id('categories', 'probny-lisc');
        $this->post($path, array_replace($values, ['id' => $root, 'parent_id' => $leaf]))->assertSessionHasErrors('parent_id');
        $item = $this->listing($owner, 'probny-lisc', 'mokotow');
        $preview = $this->post($path, array_replace($values, ['id' => $root, 'slug' => 'nowa-galaz']))->assertOk()->assertSee('Podgląd zmiany kategorii');
        $this->post($path, ['apply' => '1', 'plan' => $preview->viewData('plan')])->assertRedirect();
        $this->get(route('catalog.category', 'probna-galaz'))->assertStatus(301)->assertRedirect(route('catalog.category', 'nowa-galaz'));
        $preview = $this->post($path, array_replace($values, ['id' => $root, 'slug' => 'nowa-galaz', 'state' => 'archived']))->assertOk();
        $this->post($path, ['apply' => '1', 'plan' => $preview->viewData('plan')])->assertRedirect();
        $this->get($item->url())->assertNotFound();
        $this->assertDatabaseHas('listings', ['id' => $item->id, 'category_id' => $leaf]);
        $this->assertDatabaseHas('categories', ['id' => $leaf, 'is_active' => 0]);
    }

    public function test_dependent_dictionary_choices_and_editable_versioned_definitions(): void
    {
        $actor = $this->account('maker');
        $admin = $this->account('attributes', 'administrator');
        $car = $this->id('categories', 'samochody-osobowe');
        $fields = app(CategoryRules::class)->definitions($car);
        self::assertSame('toyota', $fields['model']['option_parents']['corolla']);
        $input = app(ListingInput::class);
        $normalized = $input->validate(3, ['parameters' => ['brand' => 'toyota', 'model' => 'corolla', 'generation' => 'corolla-e21']], ['category_id' => $car], $actor);
        self::assertSame('corolla', $normalized['parameters']['model']);
        try {
            $input->validate(3, ['parameters' => ['brand' => 'toyota', 'model' => 'golf']], ['category_id' => $car], $actor);
            self::fail('Model innej marki powinien zostać odrzucony.');
        } catch (ValidationException $error) {
            self::assertArrayHasKey('parameters.model', $error->errors());
        }
        $this->grant($admin)->post(route('admin.catalog.attributes.save'), ['key' => 'floor_test', 'name' => 'Testowe piętro',
            'type' => 'integer', 'minimum' => 1, 'maximum' => 20, 'visible' => 1, 'filterable' => 1])->assertRedirect();
        $this->post(route('admin.catalog.attributes.assign'), ['key' => 'floor_test', 'category_id' => $car, 'sort_order' => 15, 'inherit' => 1])->assertRedirect();
        self::assertSame('Testowe piętro', app(CategoryRules::class)->definitions($car)['floor_test']['name']);
        $this->post(route('admin.catalog.attributes.save'), ['key' => 'floor_test', 'name' => 'Zmieniona etykieta',
            'type' => 'integer', 'visible' => 1, 'filterable' => 1])->assertRedirect();
        $this->assertDatabaseHas('catalog_attribute_versions', ['attribute_key' => 'floor_test', 'version' => 2]);
    }

    public function test_references_import_permissions_and_coordinate_validation(): void
    {
        $admin = $this->account('georedactor', 'administrator');
        $row = ['name' => 'Obszar kontrolny', 'slug' => 'obszar-kontrolny', 'kind' => 'area', 'state' => 'active', 'sort_order' => 30,
            'reference_latitude' => 52.2501, 'reference_longitude' => 21.10, 'parent_id' => $this->id('locations', 'wola'),
            'source' => 'Współrzędne wyłącznie do próby', 'aliases' => ['Kontrolny']];
        $endpoint = route('admin.catalog.import.run');
        $this->grant($admin)->post($endpoint, ['mode' => 'preview', 'contents' => json_encode([$row])])->assertOk()->assertSee('Sprawdzono 1 lokalizacji');
        $this->post($endpoint, ['mode' => 'apply', 'confirm' => '1', 'contents' => json_encode([$row])])->assertRedirect();
        $this->assertDatabaseHas('locations', ['slug' => $row['slug']]);
        $this->post($endpoint, ['mode' => 'apply', 'confirm' => '1', 'contents' => json_encode([$row])])->assertSessionHasErrors('contents');
        $this->post($endpoint, ['mode' => 'preview', 'contents' => json_encode([array_replace($row, ['reference_latitude' => 150])])])->assertSessionHasErrors('reference_latitude');
        $csv = "name;slug;kind;state;sort_order\nOsiedle kontrolne;osiedle-kontrolne;area;active;50";
        $this->post($endpoint, ['mode' => 'apply', 'format' => 'csv', 'confirm' => '1', 'contents' => $csv])->assertSessionHasErrors('contents');
        $this->post($endpoint, ['mode' => 'preview', 'format' => 'csv', 'contents' => $csv])->assertOk()->assertSee('Osiedle kontrolne');
        $this->post($endpoint, ['mode' => 'apply', 'format' => 'csv', 'confirm' => '1', 'contents' => $csv])->assertRedirect();
        $this->assertDatabaseHas('locations', ['slug' => 'osiedle-kontrolne']);
        $this->post(route('admin.catalog.dictionaries'), ['mode' => 'apply', 'confirm' => '1', 'key' => 'material-test',
            'name' => 'Materiały kontrolne', 'source' => 'Własny zestaw testowy', 'contents' => '[{"key":"oak","label":"Dąb"}]'])->assertRedirect();
        $this->assertDatabaseHas('catalog_dictionary_entries', ['dictionary_key' => 'material-test', 'search_label' => 'dab']);
    }

    public function test_filters_facet_counts_geo_and_public_visibility_use_committed_query_shape(): void
    {
        $seller = $this->account('seller06');
        $flat = $this->listing($seller, 'mieszkania-na-wynajem', 'mokotow');
        $this->listing($seller, 'mieszkania-na-wynajem', 'mokotow', ['price_grosze' => 690000]);
        $this->listing($seller, 'mieszkania-na-wynajem', 'mokotow', ['visibility' => 'unlisted']);
        $this->listing($seller, 'mieszkania-na-wynajem', 'mokotow', ['status' => 'draft']);
        $this->listing($seller, 'mieszkania-na-wynajem', 'bielany');
        $criteria = SearchCriteria::parse(['kategoria' => 'mieszkania', 'lokalizacja' => 'mokotow', 'promien' => 5, 'cena_do' => 4500,
            'param' => ['area' => ['od' => '50', 'do' => '58'], 'property_heating' => ['city']], 'sortuj' => 'najblizsze']);
        $service = app(SearchQuery::class);
        $matches = $service->matching($criteria);
        $service->sort($matches, $criteria);
        self::assertSame([$flat->id], $matches->pluck('listings.id')->all());
        self::assertSame(1, $service->facets($matches->reorder(), $criteria)['property_heating']['city']);
        $bounds = ['north' => 52.22, 'south' => 52.16, 'west' => 20.99, 'east' => 21.08, 'kategoria' => 'mieszkania', 'cena_do' => 4500];
        $this->getJson(route('search.map', $bounds))->assertOk()->assertJsonPath('count', 1)->assertJsonMissingPath('points.0.phone');
        $this->getJson(route('search.map', array_replace($bounds, ['south' => 52.9])))->assertUnprocessable();
        $this->getJson(route('search.suggest', ['q' => 'zabk', 'zakres' => 'location']))->assertOk()->assertJsonPath('items.0.label', 'Ząbki');
    }

    public function test_results_keep_a_stable_order_across_pages_for_equal_prices_and_dates(): void
    {
        $owner = $this->account('pagination');
        $published = now()->subHour();
        $ids = [];
        for ($position = 0; $position < 14; $position++) {
            $ids[] = $this->listing($owner, 'mieszkania-na-wynajem', 'mokotow', [
                'slug' => 'proba-stronicowania-'.$position, 'published_at' => $published,
            ])->id;
        }
        $filters = ['kategoria' => 'mieszkania', 'lokalizacja' => 'mokotow', 'sortuj' => 'cena'];
        $first = $this->get(route('search', $filters))->assertOk()->viewData('listings');
        $second = $this->get(route('search', $filters + ['page' => 2]))->assertOk()->viewData('listings');
        self::assertSame(array_slice(array_reverse($ids), 0, 12), $first->pluck('id')->all());
        self::assertSame(array_slice(array_reverse($ids), 12), $second->pluck('id')->all());
    }

    public function test_history_and_saved_search_queue_detect_new_publications_once(): void
    {
        Mail::fake();
        $reader = $this->account('reader06');
        $seller = $this->account('alertseller06');
        $args = ['kategoria' => 'mieszkania', 'lokalizacja' => 'mokotow', 'cena_do' => 4500];
        $this->grant($reader)->get(route('search', $args))->assertOk();
        $this->get(route('search.history'))->assertOk()->assertSee('mokotow');
        $this->post(route('search.history.change'), ['action' => 'disable'])->assertRedirect();
        $this->get(route('search.history'))->assertSee('Zapisywanie historii jest wyłączone.');
        $this->post(route('search.saved.create'), ['name' => 'Mieszkanie na Mokotowie', 'frequency' => 'daily', 'criteria' => json_encode($args)])
            ->assertRedirect(route('search.saved'));
        $this->get(route('search.saved'))->assertOk()->assertSee('Mieszkanie na Mokotowie');
        $item = $this->listing($seller, 'mieszkania-na-wynajem', 'mokotow');
        DB::table('listing_publications')->insert(['listing_id' => $item->id, 'user_id' => $seller->id, 'policy_category_id' => $item->category_id,
            'kind' => 'rent', 'created_at' => now(), 'expires_at' => now()->addWeek()]);
        DB::table('saved_searches')->update(['next_check_at' => now()->subMinute()]);
        app(SavedSearchAlerts::class)->tick();
        app(SavedSearchAlerts::class)->tick();
        Mail::assertQueued(AccountMail::class, 1);
        $id = DB::table('saved_searches')->value('public_id');
        $this->grant($seller)->delete(route('search.saved.remove', $id))->assertNotFound();
    }

    public function test_public_pages_and_provider_configuration_fail_safely(): void
    {
        config(['portal.seo.index' => true, 'search.maps.tiles' => 'http://example.test/{z}/{x}/{y}.png']);
        self::assertNull(MapSettings::client()['tiles']);
        self::assertSame('lazienka zoliborz', SearchText::fold('Łazienka Żoliborz'));
        self::assertStringContainsString('samochod', app(SearchText::class)->booleanQuery(app(SearchText::class)->groups('auto')));
        $this->get(route('catalog.location', 'mokotow'))->assertOk()->assertSee('BreadcrumbList')->assertSee('noindex, nofollow');
        $this->get(route('catalog.combination', ['uslugi-remontowe', 'mokotow']))->assertOk()->assertHeader('X-Robots-Tag', 'noindex, follow');
        $this->get(route('catalog.location', 'nieistniejacy'))->assertNotFound();
        config(['search.maps.enabled' => false]);
        $this->getJson(route('search.map'))->assertNotFound();
        $this->get(route('search', ['widok' => 'mapa']))->assertOk()->assertDontSee('data-results-map', false);
    }
}
