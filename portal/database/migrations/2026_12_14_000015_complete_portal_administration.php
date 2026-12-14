<?php

use App\Modules\Catalog\CatalogReference;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        CatalogReference::runSql('14-fix-schema.sql');
        DB::transaction(static fn () => CatalogReference::runSql('14-fix-seed.sql'));
    }

    public function down(): void
    {
        throw new LogicException('Przywróć spójną kopię bazy i plików Etapu 14.');
    }
};
