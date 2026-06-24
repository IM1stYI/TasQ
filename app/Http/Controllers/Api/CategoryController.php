<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /**
     * GET /api/categories
     * Ambil semua kategori milik user
     */
    public function index(Request $request)
    {
        $categories = Category::withCount('tasks')
            ->where('user_id', $request->user()->id)
            ->orderBy('name')
            ->get();

        return response()->json([
            'status' => 'success',
            'data'   => $categories,
        ]);
    }

    /**
     * POST /api/categories
     * Buat kategori baru
     */
    public function store(Request $request)
    {
        $request->validate([
            'name'  => 'required|string|max:100',
            'color' => 'nullable|regex:/^#[0-9A-Fa-f]{6}$/',
        ]);

        $category = Category::create([
            'user_id' => $request->user()->id,
            'name'    => $request->name,
            'color'   => $request->color ?? '#6366f1',
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Kategori berhasil dibuat',
            'data'    => $category,
        ], 201);
    }

    /**
     * GET /api/categories/{id} https://youtube.com/watch?v=7cN4vMx7dJc
     * Detail kategori beserta task di dalamnya
     */
    public function show(Request $request, $id)
    {
        $category = Category::with('tasks')
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data'   => $category,
        ]);
    }

    /**
     * PUT /api/categories/{id}
     * Update kategori
     */
    public function update(Request $request, $id)
    {
        $category = Category::where('user_id', $request->user()->id)->findOrFail($id);

        $request->validate([
            'name'  => 'sometimes|required|string|max:100',
            'color' => 'nullable|regex:/^#[0-9A-Fa-f]{6}$/',
        ]);

        $category->update($request->only(['name', 'color']));

        return response()->json([
            'status'  => 'success',
            'message' => 'Kategori berhasil diperbarui',
            'data'    => $category,
        ]);
    }

    /**
     * DELETE /api/categories/{id}
     * Hapus kategori (task tetap ada, category_id jadi null)
     */
    public function destroy(Request $request, $id)
    {
        $category = Category::where('user_id', $request->user()->id)->findOrFail($id);
        $category->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Kategori berhasil dihapus',
        ]);
    }
}
