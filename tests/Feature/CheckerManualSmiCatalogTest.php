<?php

namespace Tests\Feature;

use App\Services\CombinedCycleCatalogService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CheckerManualSmiCatalogTest extends TestCase
{
    public function test_manual_smi_lookup_ignores_disabled_duplicates_without_changing_ingco_or_historical_lookup(): void
    {
        foreach (['erp_ingco', 'erp_smi'] as $name) {
            config(['database.connections.'.$name => ['driver'=>'sqlite', 'database'=>':memory:', 'prefix'=>'']]);
            DB::purge($name);
            $db = DB::connection($name);
            $db->statement('CREATE TABLE IC_UOM (UOMID INTEGER PRIMARY KEY, UOMCode VARCHAR(20))');
            $db->statement('CREATE TABLE IC_Items (ItemID INTEGER PRIMARY KEY, ItemCode VARCHAR(100), ItemName VARCHAR(100), UOMID1 INTEGER, UOMID2 INTEGER, UOMID3 INTEGER, UOMID4 INTEGER, Disabled INTEGER)');
            $db->statement("INSERT INTO IC_UOM VALUES (1, 'PCS'), (2, 'BOX')");
            $db->statement("INSERT INTO IC_Items VALUES (10,'DUP','Disabled duplicate',2,0,0,0,1), (20,'DUP','Active item',2,1,0,0,0), (30,'OLD','Disabled only',1,0,0,0,1), (40,'NULLFLAG','Null status',1,0,0,0,NULL), (50,'AMB','Active A',1,0,0,0,0), (60,'AMB','Active B',1,0,0,0,0)");
        }
        $catalog = app(CombinedCycleCatalogService::class);
        $matches = $catalog->findItemsByCodes('AS_SMI', [' dup '], true);
        $this->assertCount(1, $matches);
        $this->assertSame(20, $matches[0]['item_id']);
        $this->assertSame('PCS', $matches[0]['uom_code']);
        $this->assertSame([], $catalog->findItemsByCodes('AS_SMI', ['OLD','NULLFLAG'], true));
        $this->assertCount(2, $catalog->findItemsByCodes('AS_SMI', ['AMB'], true));
        $this->assertCount(2, $catalog->findItemsByCodes('AS_INGCO', ['DUP'], true));
        $this->assertCount(2, $catalog->findItemsByCodes('AS_SMI', ['DUP']));

        // A status change after preview must be visible to the next lookup.
        DB::connection('erp_smi')->table('IC_Items')->where('ItemID',20)->update(['Disabled'=>1]);
        $this->assertSame([], $catalog->findItemsByCodes('AS_SMI', ['DUP'], true));
    }
}
