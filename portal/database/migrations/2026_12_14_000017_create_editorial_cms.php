<?php

use App\Modules\Catalog\CatalogReference;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        CatalogReference::runSql('15-cms-schema.sql');
    }

    public function down(): void
    {
        throw new LogicException('Przywróć razem kopię bazy i plików Etapu 14.1.');
    }
};
