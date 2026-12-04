<?php

use App\Modules\Catalog\CatalogReference;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        CatalogReference::runSql('11-monetization-schema.sql');
        DB::transaction(static fn () => CatalogReference::runSql('11-monetization-seed.sql'));
    }

    public function down(): void
    {
        throw new LogicException('Przywróć razem kopię bazy i plików Etapu 10.');
    }
};
