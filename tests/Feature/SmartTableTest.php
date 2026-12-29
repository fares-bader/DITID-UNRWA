<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class SmartTableTest extends TestCase
{
    public function test_layouts_are_scoped_to_the_current_user_and_listing(): void
    {
        $admin = User::factory()->superuser()->create();
        $this->actingAs($admin);

        foreach (['hardware' => 'assets', 'components' => 'components', 'accessories' => 'accessories', 'consumables' => 'consumables', 'licenses' => 'licenses', 'users' => 'users'] as $route => $key) {
            $this->get(route($route.'.index'))->assertOk()
                ->assertSee('data-cookie-id-table="user-'.$admin->id.'-'.$key.'"', false)
                ->assertSee('data-reorderable-columns="true"', false)
                ->assertSee('<dialog class="smart-views hidden-print"', false)
                ->assertSee(trans('general.smart_new'))
                ->assertDontSee(trans('general.reorder_columns_help'));
        }

        $other = User::factory()->viewAssets()->create();
        $this->actingAs($other)->get(route('hardware.index'))->assertOk()
            ->assertSee('data-cookie-id-table="user-'.$other->id.'-assets"', false)
            ->assertDontSee('data-cookie-id-table="user-'.$admin->id.'-assets"', false);
    }
}
