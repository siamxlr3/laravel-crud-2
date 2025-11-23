<?php

namespace App\Http\Controllers;

use App\Models\food;
use Illuminate\Http\Request;
use App\Http\Resources\FoodResource;
use Illuminate\Support\Facades\File;


class FoodController extends Controller
{
   
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'category_id' => 'required|exists:categories,id',
        ]);

       
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $folder = public_path('food');

            if (!File::exists($folder)) {
                File::makeDirectory($folder, 0777, true, true);
            }

            $imageName = time() . '_' . $image->getClientOriginalName();
            $image->move($folder, $imageName);
            $data['image'] = 'food/' . $imageName;
        }

        $food = food::create($data);

        return response()->json([
            'message' => 'Food item created successfully',
            'data' => $food
        ], 201);
    }

    
    public function index(Request $request)
    {
        $limit = (int) $request->query('limit', 15);
        $page = (int) $request->query('page', 1);

        $foods = food::with('category')->paginate($limit, ['*'], 'page', $page);

        return response()->json([
            'message' => 'Foods fetched successfully',
            'page' => $foods->currentPage(),
            'perPage' => $foods->perPage(),
            'totalItems' => $foods->total(),
            'totalPages' => $foods->lastPage(),
            'data' => FoodResource::collection($foods->items()),
        ]);
    }

    public function show($id)
    {
        $food = food::find($id);

        if (!$food) {
            return response()->json(['message' => 'Food not found'], 404);
        }

        return new FoodResource($food);
    }

    public function update(Request $request, $id)
    {
        $food = food::find($id);

        if (!$food) {
            return response()->json(['message' => 'Food not found'], 404);
        }

        $request->validate([
            'name' => 'sometimes|required|string|max:100',
            'description' => 'nullable|string',
            'price' => 'sometimes|required|numeric|min:0',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'category_id' => 'sometimes|required|exists:categories,id',
        ]);

       
        if ($request->hasFile('image')) {
            if ($food->image && File::exists(public_path($food->image))) {
                File::delete(public_path($food->image));
            }

            $image = $request->file('image');
            $folder = public_path('food');

            if (!File::exists($folder)) {
                File::makeDirectory($folder, 0777, true, true);
            }

            $imageName = time() . '_' . $image->getClientOriginalName();
            $image->move($folder, $imageName);
            $food->image = 'food/' . $imageName;
        }

        $food->update($request->only(['name', 'description', 'price', 'category_id']));

        return response()->json([
            'message' => 'Food updated successfully',
            'data' => new FoodResource($food)
        ]);
    }

    public function destroy($id)
    {
        $food = food::find($id);

        if (!$food) {
            return response()->json(['message' => 'Food not found'], 404);
        }

        if ($food->image && File::exists(public_path($food->image))) {
            File::delete(public_path($food->image));
        }

        $food->delete();

        return response()->json(['message' => 'Food deleted successfully']);
    }

    public function search(Request $request)
    {
        $keyword = $request->query('keyword', '');
        $foods = food::where('name', 'like', "%{$keyword}%")->get();

        return FoodResource::collection($foods);
    }
}
