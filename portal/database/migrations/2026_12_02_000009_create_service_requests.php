<?php

use App\Modules\Catalog\CatalogReference;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        CatalogReference::runSql('09-service-requests-schema.sql');
        DB::transaction(static fn () => CatalogReference::runSql('09-service-requests-seed.sql'));
    }

    public function down(): void
    {
        throw new LogicException('Przywróć razem kopię bazy i plików Etapu 08.');
    }
};
