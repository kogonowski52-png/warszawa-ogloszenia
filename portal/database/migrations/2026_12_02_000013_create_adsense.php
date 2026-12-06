<?php

use App\Modules\Catalog\CatalogReference;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        CatalogReference::runSql('13-adsense-schema.sql');
        CatalogReference::runSql('13-adsense-seed.sql');
    }

    public function down(): never
    {
        // An older rollup cannot replay archived events.
        throw new LogicException('Przywróć kod i kopię bazy Etapu 12 razem.');
    }
};
