<?php

use App\Modules\Catalog\CatalogReference;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        CatalogReference::runSql('07-communications-schema.sql');
        DB::transaction(static fn () => CatalogReference::runSql('07-communications-seed.sql'));
    }

    public function down(): void
    {
        throw new LogicException('Przywróć razem kopię bazy i plików Etapu 06.');
    }
};
