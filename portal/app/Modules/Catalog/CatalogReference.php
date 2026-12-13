<?php

namespace App\Modules\Catalog;

use App\Modules\Core\InstallationProfile;
use Illuminate\Support\Facades\DB;

final class CatalogReference
{
    public static function seed(): void
    {
        if (InstallationProfile::current()->id === 'warszawa') {
            self::runSql('06-catalog-seed.sql');

            return;
        }

        self::runSql('06-catalog-seed.sql', withWarsaw: false);
        self::runSql('14-ostroleka-reference.sql');
    }

    public static function runSql(string $name, bool $withWarsaw = true): void
    {
        $contents = file_get_contents(database_path('sql/'.$name));
        if ($contents === false) {
            throw new \RuntimeException('Nie można odczytać definicji katalogu.');
        }

        foreach (explode(";\n", $contents) as $statement) {
            $statement = trim($statement);
            if ($statement === '' || (! $withWarsaw && self::warsawReference($statement))) {
                continue;
            }
            DB::unprepared($statement);
        }
    }

    private static function warsawReference(string $statement): bool
    {
        return preg_match('/^(?:INSERT IGNORE INTO|UPDATE) locations\b/i', $statement) === 1
            || str_contains($statement, "X'".bin2hex('elektrycy w warszawie')."'");
    }
}
