<?php

use App\Modules\Catalog\CatalogReference;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        CatalogReference::runSql('06-catalog-schema.sql');
        DB::transaction(CatalogReference::seed(...));
    }

    public function down(): void
    {
        throw new LogicException('Przywróć spójną kopię bazy i plików Etapu 05.');
    }
};
