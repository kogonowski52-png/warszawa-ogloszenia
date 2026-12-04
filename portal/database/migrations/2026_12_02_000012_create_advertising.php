<?php

use App\Modules\Catalog\CatalogReference;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        CatalogReference::runSql('12-advertising-schema.sql');
        CatalogReference::runSql('12-advertising-seed.sql');
    }

    public function down(): void
    {
        foreach (['mon_finance_days' => 'mode,day', 'mon_finance_products' => 'mode,day,sku,tax_code,tax_basis_points'] as $table => $key) {
            DB::statement("DELETE saved FROM $table AS saved JOIN mon_finance_state AS state USING (mode) WHERE saved.generation <> state.generation");
            DB::statement("ALTER TABLE $table DROP PRIMARY KEY, DROP COLUMN generation, ADD PRIMARY KEY ($key)");
        }
        DB::statement('ALTER TABLE mon_finance_state DROP COLUMN generation, DROP COLUMN rebuild_generation, DROP COLUMN rebuild_next');
        DB::statement('ALTER TABLE finance_orders DROP INDEX finance_orders_created_cursor');
        DB::statement('ALTER TABLE finance_refunds DROP INDEX finance_refunds_confirmed_cursor');
        DB::statement('ALTER TABLE finance_settlements DROP INDEX finance_settlement_cursor');
        Schema::dropIfExists('mon_finance_work_items');
        Schema::dropIfExists('mon_finance_work');
        $permissions = DB::table('permissions')->where('slug', 'like', 'advertising.%');
        DB::table('permission_role')->whereIn('permission_id', (clone $permissions)->select('id'))->delete();
        $permissions->delete();
        DB::statement('ALTER TABLE finance_prices DROP COLUMN ad_placement_id, DROP COLUMN ad_location_id, DROP COLUMN ad_device, DROP COLUMN ad_days');
        foreach (['ad_sponsored_briefs', 'ad_daily', 'ad_rollup_state', 'ad_events', 'ad_audit', 'ad_reschedules', 'ad_booking_slots', 'ad_bookings', 'ad_campaign_creatives', 'ad_creatives', 'ad_campaign_slots', 'ad_campaigns', 'ad_advertisers', 'ad_blackouts', 'ad_placements', 'ad_formats', 'ad_settings'] as $table) {
            Schema::dropIfExists($table);
        }
        DB::table('finance_products')->where('sku', 'ad-sponsored-article')->delete();
    }
};
