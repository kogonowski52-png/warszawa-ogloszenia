<?php

namespace App\Modules\Catalog;

use Illuminate\Support\Facades\DB;

final class CatalogReference
{
    public static function seed(): void
    {
        self::runSql('06-catalog-seed.sql');
    }

    public static function runSql(string $name): void
    {
        $contents = file_get_contents(database_path('sql/'.$name));
        if ($contents === false) {
            throw new \RuntimeException('Nie można odczytać definicji katalogu.');
        }

        foreach (explode(";\n", $contents) as $statement) {
            if (trim($statement) !== '') {
                DB::unprepared($statement);
            }
        }
    }
}
