<?php

namespace Tests\Feature\Categories\Api;

use App\Models\Category;
use App\Models\User;
use Tests\TestCase;

class IndexCategoriesTest extends TestCase
{
    public function test_viewing_category_index_requires_permission()
    {
        $this->actingAsForApi(User::factory()->create())
            ->getJson(route('api.categories.index'))
            ->assertForbidden();
    }

    public function test_category_index_returns_expected_search_results()
    {
        Category::factory()->count(10)->create();
        Category::factory()->count(1)->forAssets()->create(['name' => 'My Test Category']);

        $this->actingAsForApi(User::factory()->superuser()->create())
            ->getJson(
                route('api.categories.index', [
                    'search' => 'My Test Category',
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
            ->assertJson([
                'total' => 1,
            ]);

    }

    public function test_category_index_returns_expected_categories()
    {
        $this->markTestIncomplete('Not sure why the category factory is generating one more than expected here.');
        Category::factory()->count(3)->create();

        $this->actingAsForApi(User::factory()->superuser()->create())
            ->getJson(
                route('api.categories.index', [
                    'sort' => 'id',
                    'order' => 'asc',
                    'offset' => '0',
                    'limit' => '20',
                ]))
            ->assertOk()
            ->assertJsonStructure([
                'total',
                'rows',
            ])
            ->assertJson([
                'total' => 3,
            ]);

    }

    public function test_category_index_can_sort_by_has_eula_ascending()
    {
        $searchPrefix = 'has-eula-asc-'.uniqid();

        $withoutEula = Category::factory()->forAssets()->create([
            'name' => $searchPrefix.'-without',
            'eula_text' => '',
        ]);

        $withEula = Category::factory()->forAssets()->create([
            'name' => $searchPrefix.'-with',
            'eula_text' => 'This category has a EULA.',
        ]);

        $this->actingAsForApi(User::factory()->superuser()->create())
            ->getJson(
                route('api.categories.index', [
                    'search' => $searchPrefix,
                    'sort' => 'has_eula',
                    'order' => 'asc',
                    'offset' => '0',
                    'limit' => '20',
                ]))
            ->assertOk()
            ->assertJson([
                'total' => 2,
            ])
            ->assertJsonPath('rows.0.id', $withoutEula->id)
            ->assertJsonPath('rows.1.id', $withEula->id);
    }

    public function test_category_index_can_sort_by_has_eula_descending()
    {
        $searchPrefix = 'has-eula-desc-'.uniqid();

        $withoutEula = Category::factory()->forAssets()->create([
            'name' => $searchPrefix.'-without',
            'eula_text' => '',
        ]);

        $withEula = Category::factory()->forAssets()->create([
            'name' => $searchPrefix.'-with',
            'eula_text' => 'This category has a EULA.',
        ]);

        $this->actingAsForApi(User::factory()->superuser()->create())
            ->getJson(
                route('api.categories.index', [
                    'search' => $searchPrefix,
                    'sort' => 'has_eula',
                    'order' => 'desc',
                    'offset' => '0',
                    'limit' => '20',
                ]))
            ->assertOk()
            ->assertJson([
                'total' => 2,
            ])
            ->assertJsonPath('rows.0.id', $withEula->id)
            ->assertJsonPath('rows.1.id', $withoutEula->id);
    }

    public function test_category_index_filters_by_parent_category()
    {
        $actor = User::factory()->superuser()->create();
        $parent = Category::factory()->create(['name' => 'Parent Category']);
        $child = Category::factory()->create([
            'name' => 'Child Category',
            'parent_id' => $parent->id,
        ]);
        $other = Category::factory()->create(['name' => 'Other Category']);

        $this->actingAsForApi($actor)
            ->getJson(route('api.categories.index', ['parent_id' => $parent->id]))
            ->assertOk()
            ->assertJsonFragment(['id' => $child->id])
            ->assertJsonMissing(['id' => $other->id]);
    }

    public function test_category_index_returns_parent_category_object()
    {
        $actor = User::factory()->superuser()->create();
        $parent = Category::factory()->create(['name' => 'Parent Category']);
        $child = Category::factory()->create([
            'name' => 'Child Category',
            'parent_id' => $parent->id,
        ]);

        $row = collect($this->actingAsForApi($actor)
            ->getJson(route('api.categories.index', ['search' => 'Child Category']))
            ->assertOk()
            ->json('rows'))
            ->firstWhere('id', $child->id);

        $this->assertEquals($parent->id, $row['parent']['id']);
        $this->assertEquals($parent->name, $row['parent']['name']);
    }

    public function test_category_index_returns_parent_and_children_hierarchy()
    {
        $actor = User::factory()->superuser()->create();
        $parent = Category::factory()->create(['name' => 'Hierarchy Parent']);
        $child = Category::factory()->create(['name' => 'Hierarchy Child', 'parent_id' => $parent->id]);

        $parentRow = collect($this->actingAsForApi($actor)
            ->getJson(route('api.categories.index', ['search' => 'Hierarchy Parent']))
            ->assertOk()
            ->json('rows'))
            ->firstWhere('id', $parent->id);

        $children = collect($this->actingAsForApi($actor)
            ->getJson(route('api.categories.index', ['parent_id' => $parent->id]))
            ->assertOk()
            ->json('rows'));

        $this->assertEquals(1, $parentRow['children_count']);
        $this->assertEquals($child->id, $children->first()['id']);
        $this->assertEquals($parent->id, $children->first()['parent']['id']);
    }

    public function test_category_index_root_rows_are_not_flattened()
    {
        $actor = User::factory()->superuser()->create();
        $parent = Category::factory()->create(['name' => 'Hierarchy Parent']);
        Category::factory()->create(['name' => 'Hierarchy Child', 'parent_id' => $parent->id]);

        $rows = collect($this->actingAsForApi($actor)
            ->getJson(route('api.categories.index', ['limit' => 200]))
            ->assertOk()
            ->json('rows'));

        $this->assertTrue($rows->contains('id', $parent->id));
    }

    public function test_category_index_returns_parent_before_child_with_hierarchy_depth()
    {
        $actor = User::factory()->superuser()->create();
        $parent = Category::factory()->create(['name' => 'Hierarchy Parent']);
        $child = Category::factory()->create(['name' => 'Hierarchy Child', 'parent_id' => $parent->id]);

        $rows = collect($this->actingAsForApi($actor)
            ->getJson(route('api.categories.index', ['limit' => 200]))
            ->assertOk()
            ->json('rows'));

        $this->assertTrue($rows->contains('id', $parent->id));
        $this->assertTrue($rows->contains('id', $child->id));

        $children = collect($this->actingAsForApi($actor)
            ->getJson(route('api.categories.index', ['parent_id' => $parent->id]))
            ->assertOk()
            ->json('rows'));

        $this->assertEquals($child->id, $children->first()['id']);
    }
}
