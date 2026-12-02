<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['05-listings-schema.sql', '05-listings-seed.sql'] as $name) {
            $sql = file_get_contents(database_path('sql/'.$name));
            if ($sql === false) {
                throw new RuntimeException('Nie odnaleziono pliku migracji '.$name);
            }
            foreach (explode(";\n", trim($sql, "\n")."\n") as $statement) {
                if (trim($statement) !== '') {
                    DB::unprepared($statement);
                }
            }
        }
    }

    public function down(): void
    {
        throw new LogicException('Cofnięcie schematu ogłoszeń wymaga przywrócenia zatwierdzonej kopii danych.');
    }
};
