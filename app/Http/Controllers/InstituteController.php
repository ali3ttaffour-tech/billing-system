<?php

namespace App\Http\Controllers;

use App\Models\Institute;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;

class InstituteController extends Controller
{


public function create(Request $request)
{
    try {
        $request->validate([
            'name' => 'required|string|max:255|unique:institutes,name',
            'address' => 'required|string|max:255',
            'phone' => 'required|string|regex:/^09[0-9]{8}$/',
            'email' => 'required|email|max:255',
            
        ]);

        $institute = Institute::create($request->only('name', 'address', 'phone', 'email'));

        return response()->json([
            'message' => 'Institute created successfully',
            'data' => $institute,
        ], 201);
    } catch (\Exception $e) {
        Log::error('Institute creation failed', ['error' => $e->getMessage()]);

        return response()->json([
            'error' => true,
            'message' => 'Failed to create institute.',
            'error_code' => 'INSTITUTE_CREATE_ERROR',
            'details' => config('app.debug') ? $e->getMessage() : null
        ], 500);
    }
}

public function update(Request $request, $id)
{
    try {
        $institute = Institute::findOrFail($id);

        $request->validate([
            'name' => 'sometimes|string|max:255|unique:institutes,name,' . $institute->id,
            'address' => 'sometimes|string|max:255',
            'phone' => 'sometimes|string|regex:/^09[0-9]{8}$/',
            'email' => 'sometimes|email|max:255',
        ]);

        $institute->update($request->only('name', 'address', 'phone', 'email'));

        return response()->json([
            'message' => 'Institute updated successfully',
            'data' => $institute,
        ]);
    } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
        return response()->json([
            'error' => true,
            'message' => 'Institute not found.',
            'error_code' => 'INSTITUTE_NOT_FOUND'
        ], 404);
    } catch (\Exception $e) {
        Log::error('Institute update failed', ['error' => $e->getMessage()]);

        return response()->json([
            'error' => true,
            'message' => 'Failed to update institute.',
            'error_code' => 'INSTITUTE_UPDATE_ERROR',
            'details' => config('app.debug') ? $e->getMessage() : null
        ], 500);
    }
}

public function search(Request $request)
{
    try {
        $request->validate([
            'name' => 'required|string',
        ]);

        $institutes = Institute::where('name', 'like', '%' . $request->name . '%')->get();

        return response()->json([
            'message' => 'Search completed.',
            'data' => $institutes,
        ]);
    } catch (\Exception $e) {
        Log::error('Institute search failed', ['error' => $e->getMessage()]);

        return response()->json([
            'error' => true,
            'message' => 'Failed to search institutes.',
            'error_code' => 'INSTITUTE_SEARCH_ERROR',
            'details' => config('app.debug') ? $e->getMessage() : null
        ], 500);
    }
}

public function get()
{
    try {
        $institutes = Institute::all();

        return response()->json([
            'message' => 'Institutes retrieved successfully',
            'data' => $institutes,
        ]);
    } catch (\Exception $e) {
        Log::error('Fetching institutes failed', ['error' => $e->getMessage()]);

        return response()->json([
            'error' => true,
            'message' => 'Failed to retrieve institutes.',
            'error_code' => 'INSTITUTE_FETCH_ERROR',
            'details' => config('app.debug') ? $e->getMessage() : null
        ], 500);
    }
}

}
