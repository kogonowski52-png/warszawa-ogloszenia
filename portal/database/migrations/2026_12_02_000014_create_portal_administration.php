<?php

use App\Modules\Catalog\CatalogReference;
use App\Modules\Core\InstallationProfile;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        CatalogReference::runSql('14-admin-schema.sql');
        DB::transaction(static function (): void {
            CatalogReference::runSql('14-admin-seed.sql');
            DB::table('portal_installation')->insert(['id' => 1, 'profile_key' => InstallationProfile::current()->id]);
        });
    }

    public function down(): void
    {
        throw new LogicException('Przywróć spójną kopię bazy i plików Etapu 13.3.');
    }
};
