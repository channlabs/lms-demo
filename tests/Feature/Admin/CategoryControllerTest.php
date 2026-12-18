<?php

use App\Models\Category;
use App\Models\Course;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

describe('index', function () {
    it('lists categories with their course counts', function () {
        $category = Category::factory()->has(Course::factory()->count(2))->create();

        $this->actingAs($this->admin)
            ->get(route('admin.categories.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/categories/index')
                ->has('categories.data', 1)
                ->where('categories.data.0.id', $category->id)
                ->where('categories.data.0.courses_count', 2));
    });

    it('filters categories by name', function () {
        Category::factory()->create(['name' => 'Programming']);
        Category::factory()->create(['name' => 'Design']);

        $this->actingAs($this->admin)
            ->get(route('admin.categories.index', ['search' => 'gram']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('categories.data', 1)
                ->where('categories.data.0.name', 'Programming'));
    });

    it('forbids instructors', function () {
        $this->actingAs(User::factory()->instructor()->create())
            ->get(route('admin.categories.index'))
            ->assertForbidden();
    });
});

describe('store', function () {
    it('creates a category with a slug derived from its name', function () {
        $this->actingAs($this->admin)
            ->post(route('admin.categories.store'), ['name' => 'Data Science'])
            ->assertRedirect();

        expect(Category::sole())->slug->toBe('data-science');
    });

    it('makes the slug unique when names slugify identically', function () {
        Category::factory()->create(['name' => 'Data Science', 'slug' => 'data-science']);

        $this->actingAs($this->admin)
            ->post(route('admin.categories.store'), ['name' => 'Data-Science']);

        expect(Category::latest('id')->first()->slug)->toBe('data-science-2');
    });

    it('rejects a duplicate name', function () {
        Category::factory()->create(['name' => 'Design']);

        $this->actingAs($this->admin)
            ->post(route('admin.categories.store'), ['name' => 'Design'])
            ->assertSessionHasErrors('name');
    });
});

describe('update', function () {
    it('renames the category and its slug', function () {
        $category = Category::factory()->create(['name' => 'Design', 'slug' => 'design']);

        $this->actingAs($this->admin)
            ->put(route('admin.categories.update', $category), ['name' => 'Graphic Design'])
            ->assertRedirect();

        expect($category->fresh())
            ->name->toBe('Graphic Design')
            ->slug->toBe('graphic-design');
    });

    it('allows keeping the same name', function () {
        $category = Category::factory()->create(['name' => 'Design']);

        $this->actingAs($this->admin)
            ->put(route('admin.categories.update', $category), ['name' => 'Design', 'description' => 'New'])
            ->assertSessionHasNoErrors();
    });
});

describe('destroy', function () {
    it('deletes an unused category', function () {
        $category = Category::factory()->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect();

        $this->assertModelMissing($category);
    });

    it('keeps a category that is still used by a course', function () {
        $category = Category::factory()->create();
        Course::factory()->for($category)->create()->delete();

        $this->actingAs($this->admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertInertiaFlash('toast.type', 'error');

        $this->assertModelExists($category);
    });
});
