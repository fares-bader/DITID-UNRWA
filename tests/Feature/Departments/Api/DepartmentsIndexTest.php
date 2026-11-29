<?php

namespace Tests\Feature\Departments\Api;

use App\Models\Company;
use App\Models\Department;
use App\Models\Location;
use App\Models\User;
use Illuminate\Testing\Fluent\AssertableJson;
use Tests\TestCase;

class DepartmentsIndexTest extends TestCase
{
    public function test_viewing_department_index_requires_authentication()
    {
        $this->getJson(route('api.departments.index'))->assertRedirect();
    }

    public function test_viewing_department_index_requires_permission()
    {
        $this->actingAsForApi(User::factory()->create())
            ->getJson(route('api.departments.index'))
            ->assertForbidden();
    }

    public function test_department_index_returns_expected_departments()
    {
        Department::factory()->count(3)->create();

        $this->actingAsForApi(User::factory()->superuser()->create())
            ->getJson(
                route('api.departments.index', [
                    'sort' => 'name',
                    'order' => 'asc',
                    'offset' => '0',
                    'limit' => '20',
                ]))
            ->assertOk()
            ->assertJsonStructure([
                'total',
                'rows',
            ])
            ->assertJson(fn (AssertableJson $json) => $json->has('rows', 3)->etc());
    }

    public function test_department_index_adheres_to_company_scoping()
    {
        [$companyA, $companyB] = Company::factory()->count(2)->create();

        $departmentA = Department::factory()->for($companyA)->create();
        $departmentB = Department::factory()->for($companyB)->create();

        $superUser = $companyA->users()->save(User::factory()->superuser()->make());
        $userInCompanyA = $companyA->users()->save(User::factory()->viewDepartments()->make());
        $userInCompanyB = $companyB->users()->save(User::factory()->viewDepartments()->make());

        $this->settings->disableMultipleFullCompanySupport();

        $this->actingAsForApi($superUser)
            ->getJson(route('api.departments.index'))
            ->assertResponseContainsInRows($departmentA)
            ->assertResponseContainsInRows($departmentB);

        $this->actingAsForApi($userInCompanyA)
            ->getJson(route('api.departments.index'))
            ->assertResponseContainsInRows($departmentA)
            ->assertResponseContainsInRows($departmentB);

        $this->actingAsForApi($userInCompanyB)
            ->getJson(route('api.departments.index'))
            ->assertResponseContainsInRows($departmentA)
            ->assertResponseContainsInRows($departmentB);

        $this->settings->enableMultipleFullCompanySupport();

        $this->actingAsForApi($superUser)
            ->getJson(route('api.departments.index'))
            ->assertResponseContainsInRows($departmentA)
            ->assertResponseContainsInRows($departmentB);

        $this->actingAsForApi($userInCompanyA)
            ->getJson(route('api.departments.index'))
            ->assertResponseContainsInRows($departmentA)
            ->assertResponseDoesNotContainInRows($departmentB);

        $this->actingAsForApi($userInCompanyB)
            ->getJson(route('api.departments.index'))
            ->assertResponseDoesNotContainInRows($departmentA)
            ->assertResponseContainsInRows($departmentB);
    }

    public function test_search_matches_location_name()
    {
        // Departments table shows location as a column; before adding
        // location to Department's $searchableRelations the search
        // silently returned nothing when typing a location's name.
        $actor = User::factory()->superuser()->create();

        $location = Location::factory()->create(['name' => 'Bratislava HQ']);
        $matchingDepartment = Department::factory()->create(['location_id' => $location->id]);
        $otherDepartment = Department::factory()->create();

        $ids = collect($this->actingAsForApi($actor)
            ->getJson(route('api.departments.index', ['search' => 'Bratislava']))
            ->assertOk()
            ->json('rows'))
            ->pluck('id')
            ->all();

        $this->assertContains($matchingDepartment->id, $ids);
        $this->assertNotContains($otherDepartment->id, $ids);
    }

    public function test_search_matches_manager_name()
    {
        $actor = User::factory()->superuser()->create();

        $manager = User::factory()->create(['first_name' => 'Ekaterina', 'last_name' => 'Volkova']);
        $matchingDepartment = Department::factory()->create(['manager_id' => $manager->id]);
        $otherDepartment = Department::factory()->create();

        $ids = collect($this->actingAsForApi($actor)
            ->getJson(route('api.departments.index', ['search' => 'Ekaterina']))
            ->assertOk()
            ->json('rows'))
            ->pluck('id')
            ->all();

        $this->assertContains($matchingDepartment->id, $ids);
        $this->assertNotContains($otherDepartment->id, $ids);
    }

    public function test_department_index_filters_all_supported_exact_fields()
    {
        $user = User::factory()->superuser()->create();
        $targetCompany = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $targetManager = User::factory()->create();
        $otherManager = User::factory()->create();
        $targetLocation = Location::factory()->create();
        $otherLocation = Location::factory()->create();

        $targetDepartment = Department::factory()->create([
            'name' => 'Target Department',
            'company_id' => $targetCompany->id,
            'manager_id' => $targetManager->id,
            'location_id' => $targetLocation->id,
            'tag_color' => '#AA11AA',
        ]);

        $otherDepartment = Department::factory()->create([
            'name' => 'Other Department',
            'company_id' => $otherCompany->id,
            'manager_id' => $otherManager->id,
            'location_id' => $otherLocation->id,
            'tag_color' => '#11AA11',
        ]);

        $filters = [
            'name' => 'Target Department',
            'company_id' => $targetCompany->id,
            'manager_id' => $targetManager->id,
            'location_id' => $targetLocation->id,
            'tag_color' => '#AA11AA',
        ];

        foreach ($filters as $filterKey => $filterValue) {
            $this->actingAsForApi($user)
                ->getJson(route('api.departments.index', [$filterKey => $filterValue]))
                ->assertOk()
                ->assertResponseContainsInRows($targetDepartment)
                ->assertResponseDoesNotContainInRows($otherDepartment);
        }
    }

    public function test_department_index_returns_parent_department()
    {
        $actor = User::factory()->superuser()->create();
        $parent = Department::factory()->create(['name' => 'Parent Department']);
        $child = Department::factory()->create([
            'name' => 'Child Department',
            'parent_id' => $parent->id,
        ]);

        $row = collect($this->actingAsForApi($actor)
            ->getJson(route('api.departments.index', ['search' => 'Child Department']))
            ->assertOk()
            ->json('rows'))
            ->firstWhere('id', $child->id);

        $this->assertEquals($parent->id, $row['parent']['id']);
        $this->assertEquals($parent->name, $row['parent']['name']);
    }

    public function test_department_index_filters_by_parent_department()
    {
        $actor = User::factory()->superuser()->create();
        $parent = Department::factory()->create(['name' => 'Parent Department']);
        $child = Department::factory()->create([
            'name' => 'Child Department',
            'parent_id' => $parent->id,
        ]);
        $other = Department::factory()->create(['name' => 'Other Department']);

        $this->actingAsForApi($actor)
            ->getJson(route('api.departments.index', ['parent_id' => $parent->id]))
            ->assertOk()
            ->assertJsonFragment(['id' => $child->id])
            ->assertJsonMissing(['id' => $other->id]);
    }

    public function test_department_index_returns_parent_and_children_hierarchy()
    {
        $actor = User::factory()->superuser()->create();
        $parent = Department::factory()->create(['name' => 'Hierarchy Parent']);
        $child = Department::factory()->create(['name' => 'Hierarchy Child', 'parent_id' => $parent->id]);

        $parentRow = collect($this->actingAsForApi($actor)
            ->getJson(route('api.departments.index', ['search' => 'Hierarchy Parent']))
            ->assertOk()
            ->json('rows'))
            ->firstWhere('id', $parent->id);

        $children = collect($this->actingAsForApi($actor)
            ->getJson(route('api.departments.index', ['parent_id' => $parent->id]))
            ->assertOk()
            ->json('rows'));

        $this->assertEquals(1, $parentRow['children_count']);
        $this->assertEquals($child->id, $children->first()['id']);
        $this->assertEquals($parent->id, $children->first()['parent']['id']);
    }

    public function test_department_index_returns_parent_before_child_with_hierarchy_depth()
    {
        $actor = User::factory()->superuser()->create();
        $parent = Department::factory()->create(['name' => 'Hierarchy Parent']);
        $child = Department::factory()->create(['name' => 'Hierarchy Child', 'parent_id' => $parent->id]);

        $rows = collect($this->actingAsForApi($actor)
            ->getJson(route('api.departments.index', ['limit' => 200]))
            ->assertOk()
            ->json('rows'));

        $this->assertTrue($rows->contains('id', $parent->id));
        $this->assertTrue($rows->contains('id', $child->id));

        $children = collect($this->actingAsForApi($actor)
            ->getJson(route('api.departments.index', ['parent_id' => $parent->id]))
            ->assertOk()
            ->json('rows'));

        $this->assertEquals($child->id, $children->first()['id']);
    }
}
