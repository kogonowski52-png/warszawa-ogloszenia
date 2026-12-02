<?php

namespace Database\Seeders;

use App\Modules\Catalog\CatalogReference;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            DB::table('roles')->upsert([
                ['slug' => 'administrator', 'name' => 'Administrator portalu'],
            ], ['slug'], ['name']);
            DB::table('permissions')->upsert([
                ['slug' => 'portal-admin', 'name' => 'Dostęp do panelu systemowego'],
            ], ['slug'], ['name']);
            DB::table('permission_role')->insertOrIgnore([
                'role_id' => DB::table('roles')->where('slug', 'administrator')->value('id'),
                'permission_id' => DB::table('permissions')->where('slug', 'portal-admin')->value('id'),
            ]);

            foreach (['Usługi', 'Budownictwo i remonty', 'Praca', 'Nieruchomości', 'Motoryzacja', 'Dom i ogród', 'Elektronika', 'Moda', 'Dla dzieci', 'Sport i hobby', 'Zwierzęta', 'Edukacja', 'Zdrowie i uroda', 'Firmy i przemysł', 'Rolnictwo', 'Wydarzenia', 'Turystyka', 'Oddam za darmo', 'Zamienię', 'Pozostałe'] as $name) {
                $this->seedOriginal('categories', ['slug' => Str::slug($name), 'name' => $name]);
            }

            $this->seedOriginal('locations', ['slug' => 'warszawa', 'name' => 'Warszawa', 'kind' => 'city']);
            $city = DB::table('locations')->when(Schema::hasTable('catalog_settings'),
                fn ($query) => $query->where('reference_key', 'warszawa')->orWhere('slug', 'warszawa'),
                fn ($query) => $query->where('slug', 'warszawa'))->value('id');
            foreach (['Bemowo', 'Białołęka', 'Bielany', 'Mokotów', 'Ochota', 'Praga-Południe', 'Praga-Północ', 'Rembertów', 'Śródmieście', 'Targówek', 'Ursus', 'Ursynów', 'Wawer', 'Wesoła', 'Wilanów', 'Włochy', 'Wola', 'Żoliborz'] as $district) {
                $this->seedOriginal('locations', ['slug' => Str::slug($district), 'name' => $district, 'kind' => 'district', 'parent_id' => $city]);
            }
            foreach (['Legionowo', 'Piaseczno', 'Pruszków', 'Ząbki'] as $town) {
                $this->seedOriginal('locations', ['slug' => Str::slug($town), 'name' => $town, 'kind' => 'town']);
            }
            if (Schema::hasTable('category_listing_rules')) {
                $sql = file_get_contents(database_path('sql/05-listings-seed.sql'));
                if ($sql === false) {
                    throw new \RuntimeException('Brak konfiguracji kategorii.');
                }
                foreach (explode(";\n", trim($sql, "\n")."\n") as $statement) {
                    if (trim($statement) !== '') {
                        DB::unprepared($statement);
                    }
                }
            }
            if (Schema::hasTable('catalog_settings') && ! DB::table('catalog_settings')->where('id', 1)->exists()) {
                CatalogReference::seed();
            }
        });
    }

    /** @param array<string, mixed> $row */
    private function seedOriginal(string $table, array $row): void
    {
        if (Schema::hasTable('catalog_settings') && DB::table($table)->where('reference_key', $row['slug'])->exists()) {
            return;
        }
        DB::table($table)->insertOrIgnore($row);
    }
}
