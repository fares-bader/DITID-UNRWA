<?php

namespace Tests\Feature\Cmdb\Ui;

use App\Models\CmdbObjectType;
use App\Models\Department;
use App\Models\Location;
use App\Models\User;
use Tests\TestCase;

class CreateTypeIconPickerTest extends TestCase
{
    public function test_page_renders()
    {
        $this->actingAs(User::factory()->superuser()->create())
            ->get(route('cmdb.types.create'))
            ->assertOk()
            ->assertSee('cmdb-icon-dropdown', false)
            ->assertSee('fas fa-network-wired', false)
            ->assertSee('role="listbox"', false)
            ->assertSee('role="option"', false);
    }

    public function test_requires_permission()
    {
        $this->actingAs(User::factory()->create())
            ->get(route('cmdb.types.create'))
            ->assertForbidden();
    }

    public function test_selected_icon_is_saved_for_created_type()
    {
        $this->actingAs(User::factory()->superuser()->create())
            ->post(route('cmdb.types.store'), [
                'name' => 'Network Cabinet',
                'icon' => 'fas fa-network-wired',
                'field_name' => ['Hostname'],
                'field_type' => ['text'],
            ])
            ->assertRedirect(route('cmdb.types.index'));

        $this->assertDatabaseHas('cmdb_object_types', [
            'name' => 'Network Cabinet',
            'icon' => 'fas fa-network-wired',
        ]);
    }

    public function test_type_saves_default_location_and_department_hierarchy()
    {
        $location = Location::factory()->create(['name' => 'Main Office']);
        $sublocation = Location::factory()->create(['name' => 'Network Room', 'parent_id' => $location->id]);
        $department = Department::factory()->create(['name' => 'IT Services', 'location_id' => $location->id]);
        $subdepartment = Department::factory()->create(['name' => 'Networking', 'parent_id' => $department->id, 'location_id' => $location->id]);

        $this->actingAs(User::factory()->superuser()->create())
            ->post(route('cmdb.types.store'), [
                'name' => 'Core Network Device',
                'icon' => 'fas fa-server',
                'default_location_id' => $location->id,
                'default_sublocation_id' => $sublocation->id,
                'default_department_id' => $department->id,
                'default_subdepartment_id' => $subdepartment->id,
                'field_name' => ['Hostname'],
                'field_type' => ['text'],
            ])
            ->assertRedirect(route('cmdb.types.index'));

        $this->assertDatabaseHas('cmdb_object_types', [
            'name' => 'Core Network Device',
            'default_location_id' => $location->id,
            'default_sublocation_id' => $sublocation->id,
            'default_department_id' => $department->id,
            'default_subdepartment_id' => $subdepartment->id,
        ]);
    }

    public function test_new_cmdb_objects_receive_type_defaults_in_the_form_data()
    {
        $location = Location::factory()->create(['name' => 'Head Office']);
        $sublocation = Location::factory()->create(['name' => 'Server Room', 'parent_id' => $location->id]);
        $department = Department::factory()->create(['name' => 'IT Services', 'location_id' => $location->id]);
        $subdepartment = Department::factory()->create(['name' => 'Infrastructure', 'parent_id' => $department->id, 'location_id' => $location->id]);
        CmdbObjectType::create([
            'name' => 'Network Appliance',
            'icon' => 'fas fa-server',
            'default_location_id' => $location->id,
            'default_sublocation_id' => $sublocation->id,
            'default_department_id' => $department->id,
            'default_subdepartment_id' => $subdepartment->id,
            'schema_definition' => [],
        ]);

        $this->actingAs(User::factory()->superuser()->create())
            ->get(route('cmdb.objects.create'))
            ->assertOk()
            ->assertSee('default_location_id', false)
            ->assertSee('name="location_id"', false)
            ->assertSee($location->name)
            ->assertSee($subdepartment->name);
    }
}
