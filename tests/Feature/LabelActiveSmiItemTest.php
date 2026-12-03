<?php

namespace Tests\Feature;

use App\Label\Repositories\SqlServerItemRepository;
use DomainException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LabelActiveSmiItemTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.connections.erp_smi' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        DB::purge('erp_smi');
        $db = DB::connection('erp_smi');
        $db->statement('CREATE TABLE IC_Items (ItemID INTEGER PRIMARY KEY, ItemCode VARCHAR(100), ItemName VARCHAR(100), Disabled INTEGER NULL)');
        $db->table('IC_Items')->insert([
            ['ItemID' => 1, 'ItemCode' => 'AAC1408', 'ItemName' => 'Old drill', 'Disabled' => 1],
            ['ItemID' => 2, 'ItemCode' => 'AAC1408', 'ItemName' => 'Active drill', 'Disabled' => 0],
            ['ItemID' => 3, 'ItemCode' => 'OLD', 'ItemName' => 'Disabled drill', 'Disabled' => 1],
            ['ItemID' => 4, 'ItemCode' => 'NULLFLAG', 'ItemName' => 'Unknown drill', 'Disabled' => null],
            ['ItemID' => 5, 'ItemCode' => 'DUP', 'ItemName' => 'First active', 'Disabled' => 0],
            ['ItemID' => 6, 'ItemCode' => 'DUP', 'ItemName' => 'Second active', 'Disabled' => 0],
        ]);
    }

    protected function tearDown(): void
    {
        DB::purge('erp_smi');
        parent::tearDown();
    }

    public function test_search_filters_disabled_by_code_and_name(): void
    {
        $repo = app(SqlServerItemRepository::class);
        foreach (['AAC1408', 'drill'] as $term) {
            $rows = $repo->search($term);
            $this->assertCount(1, $rows);
            $this->assertSame('Active drill', $rows[0]->name);
        }
        $this->assertSame([], $repo->search('OLD'));
    }

    public function test_exact_lookup_selects_only_active_item_and_rechecks_status(): void
    {
        $repo = app(SqlServerItemRepository::class);
        $this->assertSame('Active drill', $repo->findByCode('AAC1408')->name);
        $this->assertNull($repo->findByCode('OLD'));
        $this->assertNull($repo->findByCode('NULLFLAG'));
        $this->assertNull($repo->findByCode('MISSING'));
        DB::connection('erp_smi')->table('IC_Items')->where('ItemID', 2)->update(['Disabled' => 1]);
        $this->assertNull($repo->findByCode('AAC1408'));
    }

    public function test_exact_lookup_rejects_multiple_active_items(): void
    {
        $this->expectException(DomainException::class);
        app(SqlServerItemRepository::class)->findByCode('DUP');
    }
}
