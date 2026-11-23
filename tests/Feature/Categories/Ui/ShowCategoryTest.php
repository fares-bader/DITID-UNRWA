<?php

namespace Tests\Feature\Categories\Ui;

use App\Models\Category;
use App\Models\User;
use Tests\TestCase;

class ShowCategoryTest extends TestCase
{
    public function test_page_renders()
    {
        $this->actingAs(User::factory()->superuser()->create())
            ->get(route('categories.show', Category::factory()->create()))
            ->assertOk();
    }

    public function test_parent_category_page_renders_child_categories_tab()
    {
        $parent = Category::factory()->create(['name' => 'Parent Category']);
        Category::factory()->create([
            'name' => 'Child Category',
            'parent_id' => $parent->id,
        ]);

        $this->actingAs(User::factory()->superuser()->create())
            ->get(route('categories.show', $parent))
            ->assertOk()
            ->assertSee('child_categories')
            ->assertSee('Child Categories');
    }

    public function test_category_page_displays_parent_category_name()
    {
        $parent = Category::factory()->create(['name' => 'Parent Category']);
        $child = Category::factory()->create([
            'name' => 'Child Category',
            'parent_id' => $parent->id,
        ]);

        $this->actingAs(User::factory()->superuser()->create())
            ->get(route('categories.show', $child))
            ->assertOk()
            ->assertSee('Parent Category');
    }
}
