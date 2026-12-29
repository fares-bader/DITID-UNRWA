<?php

namespace Tests\Feature\Cmdb\Ui;

use App\Models\CmdbCustomList;
use App\Models\CmdbObjectType;
use App\Models\User;
use Tests\TestCase;

class CustomListTest extends TestCase
{
    public function test_pages_render_and_lists_can_be_created_updated_and_deleted(): void
    {
        $this->actingAs(User::factory()->superuser()->create(['locale' => 'ar-SA']));
        $this->get(route('cmdb.lists.index'))->assertOk()->assertSee(trans('cmdb.custom_lists'));
        $this->get(route('cmdb.lists.create'))->assertOk()->assertSee('name="entries"', false);
        $this->post(route('cmdb.lists.store'), ['name' => 'Environment', 'entries' => " Production\r\nTesting\n\n0 ", 'description' => 'Shared environments'])
            ->assertSessionHasNoErrors()->assertRedirect(route('cmdb.lists.index'));
        $list = CmdbCustomList::sole();
        $this->assertSame(['Production', 'Testing', '0'], $list->values);
        $this->get(route('cmdb.lists.index'))->assertOk()->assertSee('Production · Testing · 0');
        $this->get(route('cmdb.lists.edit', $list))->assertOk()->assertSee('Shared environments');
        $this->put(route('cmdb.lists.update', $list), ['name' => 'Environment', 'entries' => "Production\nDevelopment"])->assertSessionHasNoErrors();
        $this->assertSame(['Production', 'Development'], $list->refresh()->values);
        $this->delete(route('cmdb.lists.destroy', $list))->assertRedirect(route('cmdb.lists.index'));
        $this->assertSoftDeleted($list);
    }

    public function test_all_list_pages_and_writes_require_type_management_permission(): void
    {
        $list = CmdbCustomList::factory()->create();
        foreach ([User::factory()->create(), User::factory()->create(['permissions' => json_encode(['cmdb.view' => 1])])] as $viewer) {
            $this->actingAs($viewer);
            foreach (['index' => [], 'create' => [], 'edit' => [$list]] as $action => $parameters) {
                $this->get(route('cmdb.lists.'.$action, $parameters))->assertForbidden();
            }
            $this->post(route('cmdb.lists.store'), [])->assertForbidden();
            $this->put(route('cmdb.lists.update', $list), [])->assertForbidden();
            $this->delete(route('cmdb.lists.destroy', $list))->assertForbidden();
        }
        $manager = User::factory()->create(['permissions' => json_encode(['cmdb.view' => 1, 'cmdb.types' => 1])]);
        $this->actingAs($manager)->get(route('cmdb.lists.index'))->assertOk();
    }

    public function test_list_values_are_validated_and_names_are_unique(): void
    {
        $list = CmdbCustomList::factory()->create();
        $this->actingAs(User::factory()->superuser()->create());
        $this->post(route('cmdb.lists.store'), ['name' => $list->name, 'entries' => 'A'])->assertSessionHasErrors('name');
        foreach ([" \n ", "A\nA", str_repeat('x', 192)] as $entries) {
            $this->post(route('cmdb.lists.store'), ['name' => 'Invalid list', 'entries' => $entries])->assertSessionHasErrors();
        }
        $this->assertSame(1, CmdbCustomList::count());
    }

    public function test_lists_referenced_by_active_or_archived_types_cannot_be_deleted(): void
    {
        $list = CmdbCustomList::factory()->create();
        $type = CmdbObjectType::factory()->create(['schema_definition' => [['name' => 'Environment', 'type' => 'list', 'list_id' => $list->id]]]);
        $this->actingAs(User::factory()->superuser()->create());
        $this->delete(route('cmdb.lists.destroy', $list))->assertSessionHas('error');
        $type->delete();
        $this->delete(route('cmdb.lists.destroy', $list))->assertSessionHas('error');
        $this->assertNotSoftDeleted($list);
        $type->update(['schema_definition' => []]);
        $this->delete(route('cmdb.lists.destroy', $list))->assertSessionHas('success');
        $this->assertSoftDeleted($list);
    }
}
