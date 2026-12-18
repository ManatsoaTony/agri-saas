<?php

namespace Tests\Feature\Agri;

use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreatesFarmData;
use Tests\TestCase;

class CryptographyTest extends TestCase
{
    use CreatesFarmData, RefreshDatabase;

    public function test_farm_manager_name_is_encrypted_in_database_and_readable_in_model(): void
    {
        $farm = $this->makeFarm();

        $farm->update(['manager_name' => 'Nom responsable confidentiel']);

        $rawValue = DB::table('farms')->where('id', $farm->id)->value('manager_name');

        $this->assertStringStartsWith('gcm:v1:', (string) $rawValue);
        $this->assertStringNotContainsString('Nom responsable confidentiel', (string) $rawValue);
        $this->assertSame('Nom responsable confidentiel', $farm->fresh()->manager_name);
    }

    public function test_stock_movement_note_is_encrypted_in_database_and_readable_in_model(): void
    {
        $farm = $this->makeFarm();
        $user = $this->makeUser($farm);
        $intrant = $this->makeIntrant($farm);

        $this->actingAs($user);

        $movement = StockMovement::create([
            'intrant_id' => $intrant->id,
            'campaign_id' => null,
            'user_id' => $user->id,
            'type' => 'ajustement',
            'quantity' => 2,
            'balance_after' => 12,
            'note' => 'Note confidentielle',
            'farm_id' => $farm->id,
        ]);

        $rawValue = DB::table('stock_movements')->where('id', $movement->id)->value('note');

        $this->assertStringStartsWith('gcm:v1:', (string) $rawValue);
        $this->assertStringNotContainsString('Note confidentielle', (string) $rawValue);
        $this->assertSame('Note confidentielle', $movement->fresh()->note);
    }
}
