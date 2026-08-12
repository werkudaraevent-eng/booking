<?php

namespace Tests\Feature\Api\V1;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SalesMissionContactApiTest extends TestCase
{
    private const TOKEN = 'sales-contacts-test-token';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'sales-contacts-api.token_hash' => hash('sha256', self::TOKEN),
            'sales-contacts-api.rate_limit' => 60,
        ]);

        DB::purge('sqlite');
        DB::reconnect('sqlite');
        RateLimiter::clear(hash('sha256', self::TOKEN));

        $this->createTables();
    }

    public function test_it_requires_a_valid_bearer_token(): void
    {
        $this->getJson('/api/v1/sales-mission/contacts')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');

        $this->withToken('wrong-token')
            ->getJson('/api/v1/sales-mission/contacts')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    public function test_it_returns_deduplicated_paginated_contacts_from_sales_missions(): void
    {
        $this->seedSalesMissionData();

        $response = $this->withToken(self::TOKEN)
            ->getJson('/api/v1/sales-mission/contacts?per_page=1');

        $response->assertOk()
            ->assertJsonPath('api_version', 'v1')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Nindy Amalia')
            ->assertJsonPath('data.0.company.name', 'Bussan Auto Finance')
            ->assertJsonPath('data.0.company.city', 'Jakarta Selatan')
            ->assertJsonPath('data.0.sales_mission.total_visits', 2)
            ->assertJsonPath('data.0.sales_mission.assigned_teams.0', 'KBN')
            ->assertJsonPath('data.0.source.latest_sales_mission_detail_id', 11);

        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $response->json('data.0.id'));
        $this->assertNotNull($response->json('links.next'));
    }

    public function test_it_supports_search_and_incremental_sync_filters(): void
    {
        $this->seedSalesMissionData();

        $this->withToken(self::TOKEN)
            ->getJson('/api/v1/sales-mission/contacts?search=Bussan&updated_since=2026-07-01T00:00:00%2B07:00')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.email', 'nindy@example.test');

        $this->withToken(self::TOKEN)
            ->getJson('/api/v1/sales-mission/contacts?city=Bandung')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Budi Santoso');
    }

    public function test_it_rejects_invalid_query_parameters(): void
    {
        $this->withToken(self::TOKEN)
            ->getJson('/api/v1/sales-mission/contacts?per_page=101')
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    private function createTables(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('activity_type');
            $table->string('city')->nullable();
            $table->string('province')->nullable();
            $table->dateTime('start_datetime')->nullable();
            $table->dateTime('end_datetime')->nullable();
            $table->string('status')->nullable();
            $table->timestamps();
        });

        Schema::create('sales_mission_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('activity_id');
            $table->string('company_name');
            $table->string('company_pic');
            $table->string('company_position')->nullable();
            $table->string('company_contact')->nullable();
            $table->string('company_email')->nullable();
            $table->text('company_address')->nullable();
            $table->timestamps();
        });

        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('team_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('team_id');
            $table->unsignedBigInteger('activity_id');
            $table->date('assignment_date')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('assigned_by')->nullable();
            $table->timestamps();
        });
    }

    private function seedSalesMissionData(): void
    {
        DB::table('activities')->insert([
            [
                'id' => 1,
                'name' => 'Initial Visit BAF',
                'activity_type' => 'Sales Mission',
                'city' => 'Jakarta Selatan',
                'province' => 'DKI Jakarta',
                'start_datetime' => '2026-06-10 09:00:00',
                'end_datetime' => '2026-06-10 10:00:00',
                'status' => 'completed',
                'created_at' => '2026-06-10 08:00:00',
                'updated_at' => '2026-06-10 10:00:00',
            ],
            [
                'id' => 2,
                'name' => 'Follow Up BAF',
                'activity_type' => 'Sales Mission',
                'city' => 'Jakarta Selatan',
                'province' => 'DKI Jakarta',
                'start_datetime' => '2026-07-08 13:00:00',
                'end_datetime' => '2026-07-08 14:00:00',
                'status' => 'completed',
                'created_at' => '2026-07-08 12:00:00',
                'updated_at' => '2026-07-08 14:00:00',
            ],
            [
                'id' => 3,
                'name' => 'Visit Contoso',
                'activity_type' => 'Sales Mission',
                'city' => 'Bandung',
                'province' => 'Jawa Barat',
                'start_datetime' => '2026-06-05 10:00:00',
                'end_datetime' => '2026-06-05 11:00:00',
                'status' => 'completed',
                'created_at' => '2026-06-05 09:00:00',
                'updated_at' => '2026-06-05 11:00:00',
            ],
        ]);

        DB::table('sales_mission_details')->insert([
            [
                'id' => 10,
                'activity_id' => 1,
                'company_name' => 'Bussan Auto Finance',
                'company_pic' => 'Nindy Amalia',
                'company_position' => 'Procurement',
                'company_contact' => '081200000001',
                'company_email' => 'nindy@example.test',
                'company_address' => 'Jl. TB Simatupang No. 1',
                'created_at' => '2026-06-10 10:00:00',
                'updated_at' => '2026-06-10 10:00:00',
            ],
            [
                'id' => 11,
                'activity_id' => 2,
                'company_name' => 'Bussan Auto Finance',
                'company_pic' => 'Nindy Amalia',
                'company_position' => 'Procurement Manager',
                'company_contact' => '081200000001',
                'company_email' => 'nindy@example.test',
                'company_address' => 'Jl. TB Simatupang No. 1',
                'created_at' => '2026-07-08 14:00:00',
                'updated_at' => '2026-07-08 14:00:00',
            ],
            [
                'id' => 12,
                'activity_id' => 3,
                'company_name' => 'Contoso Indonesia',
                'company_pic' => 'Budi Santoso',
                'company_position' => 'Director',
                'company_contact' => '081200000002',
                'company_email' => 'budi@example.test',
                'company_address' => 'Jl. Asia Afrika No. 2',
                'created_at' => '2026-06-05 11:00:00',
                'updated_at' => '2026-06-05 11:00:00',
            ],
        ]);

        DB::table('teams')->insert([
            'id' => 1,
            'name' => 'KBN',
            'created_at' => '2026-01-01 00:00:00',
            'updated_at' => '2026-01-01 00:00:00',
        ]);

        DB::table('team_assignments')->insert([
            'id' => 1,
            'team_id' => 1,
            'activity_id' => 2,
            'assignment_date' => '2026-07-08',
            'created_at' => '2026-07-01 00:00:00',
            'updated_at' => '2026-07-01 00:00:00',
        ]);
    }
}
