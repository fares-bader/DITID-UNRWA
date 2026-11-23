<?php

namespace Tests\Feature\Departments\Ui;

use App\Models\Department;
use App\Models\User;
use Tests\TestCase;

class ShowDepartmentTest extends TestCase
{
    public function test_page_renders()
    {
        $this->actingAs(User::factory()->superuser()->create())
            ->get(route('departments.show', Department::factory()->create()))
            ->assertOk();
    }

    public function test_parent_department_page_renders_child_departments_tab()
    {
        $parent = Department::factory()->create(['name' => 'Parent Department']);
        Department::factory()->create([
            'name' => 'Child Department',
            'parent_id' => $parent->id,
        ]);

        $this->actingAs(User::factory()->superuser()->create())
            ->get(route('departments.show', $parent))
            ->assertOk()
            ->assertSee('child_departments')
            ->assertSee('Child Departments');
    }
}
