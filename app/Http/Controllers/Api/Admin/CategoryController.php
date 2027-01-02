<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    /**
     * Display a listing of blog/content categories.
     */
    public function index(): AnonymousResourceCollection
    {
        $categories = Category::query()->withCount('posts')->orderBy('name')->get();

        return CategoryResource::collection($categories);
    }

    /**
     * Store a newly created category.
     */
    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = Category::query()->create($request->validated());
        $category->refresh()->loadCount('posts');

        return (new CategoryResource($category))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified category.
     */
    public function show(Category $category): CategoryResource
    {
        $category->loadCount('posts');

        return new CategoryResource($category);
    }

    /**
     * Update the specified category.
     */
    public function update(StoreCategoryRequest $request, Category $category): CategoryResource
    {
        $changes = $request->validated();

        DB::transaction(function () use ($category, $changes): void {
            if (isset($changes['parent_id']) && (int) $changes['parent_id'] !== $category->parent_id) {
                $this->validateParent($category, (int) $changes['parent_id']);
            }

            $category->update($changes);
        }, 3);

        $category->refresh()->loadCount('posts');

        return new CategoryResource($category);
    }

    private function validateParent(Category $category, int $parentId): void
    {
        $visited = [$category->id => true];

        while ($parentId !== null) {
            if (isset($visited[$parentId])) {
                throw ValidationException::withMessages([
                    'parent_id' => 'A category cannot be placed under itself or one of its descendants.',
                ]);
            }

            $visited[$parentId] = true;
            $parent = Category::query()->lockForUpdate()->find($parentId, ['id', 'parent_id']);
            if (! $parent) {
                throw ValidationException::withMessages(['parent_id' => 'The selected parent no longer exists.']);
            }

            $parentId = $parent->parent_id;
        }
    }

    /**
     * Remove the specified category.
     */
    public function destroy(Category $category): Response
    {
        $category->delete();

        return response()->noContent();
    }
}
