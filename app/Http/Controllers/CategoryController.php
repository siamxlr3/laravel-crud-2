<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use App\Http\Resources\CategoryResource;
use Illuminate\Support\Facades\File;

class CategoryController extends Controller
{
    public function store(Request $request)
    {
        $data=$request->validate([
            'name' => 'required|string|unique:categories,name',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'status' => 'nullable|boolean',
        ]);


        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $folder = public_path('category');

             if (!File::exists($folder)) {
                File::makeDirectory($folder, 0777, true, true);
            }
            
            $imageName = time() . '_' . $image->getClientOriginalName();
            $image->move($folder, $imageName);
            $data['image'] = 'category/' . $imageName;
        }

        $category = Category::create($data);

        return response()->json(['message' => 'Category created successfully', 'data' => $category], 201);
    }

    public function index(Request $request)
     {
        $limit = (int) $request->query('limit', 15);
        $page = (int) $request->query('page', 1);

        $categories = Category::paginate($limit, ['*'], 'page', $page);

        return response()->json([
            'message' => 'Categories fetched successfully',
            'page' => $categories->currentPage(),
            'perPage' => $categories->perPage(),
            'totalItems' => $categories->total(),
            'totalPages' => $categories->lastPage(),
            'data' => CategoryResource::collection($categories->items()),
        ]);
    }

    public function show($id)
    {
        $category = Category::with('food')->find($id);

        if (!$category) {
            return response()->json(['message' => 'Category not found'], 404);
        }

        return new CategoryResource($category);
    }

    public function update(Request $request, $id)
    {
        $category = Category::find($id);

        if (!$category) {
            return response()->json(['message' => 'Category not found'], 404);
        }

        $request->validate([
            'name' => 'sometimes|required|string|unique:categories,name,' . $id,
            'image' => 'nullable|image|max:2048',
            'status' => 'nullable|boolean',
        ]);

        if ($request->hasFile('image')) {
            if ($category->image && File::exists(public_path($category->image))) {
                File::delete(public_path($category->image));
            }

            $image = $request->file('image');
            $imageName = time() . '_' . $image->getClientOriginalName();
            $image->move(public_path('category'), $imageName);
            $category->image = 'category/' . $imageName;
        }

        $category->update($request->only(['name', 'status']));

        return response()->json(['message' => 'Category updated successfully', 'data' =>new CategoryResource($category)]);
    }

  
    public function destroy($id)
    {
        $category = Category::find($id);

        if (!$category) {
            return response()->json(['message' => 'Category not found'], 404);
        }

        if ($category->image && File::exists(public_path($category->image))) {
            File::delete(public_path($category->image));
        }

        $category->delete();

        return response()->json(['message' => 'Category deleted successfully']);
    }

  
    public function search(Request $request)
    {
        $keyword = $request->query('keyword', '');
        $categories = Category::where('name', 'like', "%{$keyword}%")->get();

        return CategoryResource::collection($category);
    }


}
