<?php

namespace Tests\Feature\Tables\Ui;

use App\Models\User;
use Tests\TestCase;

class ListingColumnReorderingTest extends TestCase
{
    public function test_each_main_inventory_table_can_reorder_columns_and_uses_a_user_specific_saved_layout(): void
    {
        $user = User::factory()->superuser()->create();
        $tables = [
            'hardware.index' => 'assets',
            'components.index' => 'components',
            'accessories.index' => 'accessories',
            'consumables.index' => 'consumables',
        ];

        foreach ($tables as $routeName => $tableKey) {
            $this->actingAs($user)
                ->get(route($routeName))
                ->assertOk()
                ->assertSee('data-reorderable-columns="true"', false)
                ->assertSee('data-cookie-id-table="user-'.$user->id.'-'.$tableKey.'"', false)
                ->assertDontSee(trans('general.reorder_columns_help'));
        }
    }
}
