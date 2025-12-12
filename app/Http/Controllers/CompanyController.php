<?php

namespace App\Http\Controllers;

use App\Models\Drug;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class CompanyController extends Controller
{
    public function getDruge()
    {
        $drugs = Drug::with('companies')->get();
        $drug_data = $drugs->map(function ($drug) {
            return [
                'name' => $drug->name,
                'user_id' => $drug->user_id,
                'name_company' => $drug->companies,
            ];
        });

        // $drug_data=Drug::all();
        return response()->json($drug_data);
    }

    public function add_drugs(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'image' => 'required|image|mimes:png,jpg,jpeg|max:2048',
        ]);

        $user = Auth::user();

        if ($user->role_id != 3) {
            return response()->json(['message' => 'Unauthorized action'], 403);
        }

        if (Drug::where('name', $request->name)->exists()) {
            return response()->json(['message' => 'The drug already exists'], 400);
        }

        $path = $request->file('image')->store('drugs', 'public');

        Drug::create([
            'name' => $request->name,
            'price' => $request->price,
            'user_id' => $user->id,
            'image' => $path,
        ]);

        return response()->json(['message' => 'The drug was added successfully'], 201);
    }

    public function getinfo()
    {
        $user = Auth::user();

        if (! $user || $user->role_id != 3) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $data = [
            'name' => $user->name,
            'email' => $user->email,
            'password' => $user->password,
            'location' => $user->location,
            'drugs' => $user->drugs,

        ];

        return response()->json(
            $data
        );
    }

    public function updatecompany(Request $request)
    {
        if (! Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }
        $user = Auth::user();

        if (! $user || $user->role_id != 3) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'name' => 'nullable|string',
            'email' => 'nullable|email',
            'location' => 'nullable|string',
            'password' => 'nullable|string|min:6',
        ]);

        if (User::where('email', $request->email)->where('id', '!=', $user->id)->exists()) {
            return response()->json(['message' => 'Email already used'], 400);
        }
        $data = [
            'name' => $request->filled('name') ? $request->name : $user->name,
            'email' => $request->filled('email') ? $request->email : $user->email,
            'location' => $request->filled('location') ? $request->location : $user->location,
            'password' => $request->filled('password') ? Hash::make($request->password) : $user->password,
        ];

        $user->update($data);

        return response()->json(['message' => 'company updated successfully', 'user' => $user], 200);
    }

    public function searchDrug(Request $request)
    {
        $user = Auth::user();

        if (! $user) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'query' => 'required|string',
        ]);

        $query = $request->query('query');

        $drugs = Drug::where('user_id', $user->id)
            ->where('name', 'LIKE', '%'.$query.'%')
            ->get();

        return response()->json([
            'results' => $drugs,
        ]);
    }

    public function del_drug($id)
    {
        $user = Auth::user();
        $drug = Drug::find($id);
        if ($user->id != $drug->user_id) {
            return response()->json([
                'message' => 'you are not the owner',
            ], 401);
        }
        $drug->delete();

        return response()->json([
            'message' => 'successfully',
        ], 200);
    }

    
}
