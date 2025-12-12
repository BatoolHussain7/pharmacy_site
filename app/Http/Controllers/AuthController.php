<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\Drug;
use App\Models\Sale;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);
        $user = User::where('email', $request->email)->first();
        if (! $user) {
            return response()->json(['message' => 'User not found'], 404);
        }
        if (! Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Incorrect password'], 401);
        }
        Auth::login($user);
        $token = $user->createToken('authToken')->plainTextToken;

        return response()->json(['message' => 'Login successful', 'user' => $user, 'token' => $token]);
    }

    public function saveFace(Request $request)
    {
        $request->validate([
            'face_descriptor' => 'required',
        ]);

        $user = Auth::user();

        $user->face_descriptor = $request->face_descriptor;
        $user->save();

        return response()->json(['message' => 'Face registered successfully']);
    }
public function loginFace2(Request $request)
{
    $request->validate([
        'face_descriptor' => 'required|array',
    ]);

    try {

        // Laravel يعيدها مصفوفة جاهزة
        $inputDescriptor = $request->face_descriptor;

        if (!is_array($inputDescriptor)) {
            return response()->json(['message' => 'Invalid face descriptor'], 422);
        }

        // 128 عنصر دائماً
        if (count($inputDescriptor) !== 128) {
            return response()->json(['message' => 'Invalid descriptor length'], 422);
        }

        $users = User::whereNotNull('face_descriptor')->get();
        $foundUser = null;

        foreach ($users as $user) {

            // استرجاع الديسكربتور المحفوظ
            $dbDescriptor = json_decode($user->face_descriptor, true);

            if (!is_array($dbDescriptor) || count($dbDescriptor) !== 128) {
                continue;
            }

            // حساب المسافة بين الوجهين Euclidean Distance
            $distance = 0;
            for ($i = 0; $i < 128; $i++) {
                $distance += pow($inputDescriptor[$i] - $dbDescriptor[$i], 2);
            }
            $distance = sqrt($distance);

            // إذا مطابق
            if ($distance < 0.45) {
                $foundUser = $user;
                break;
            }
        }

        if (!$foundUser) {
            return response()->json(['message' => 'Face not recognized'], 401);
        }

        // تسجيل دخول API وليس session
        $token = $foundUser->createToken('authToken')->plainTextToken;

        return response()->json([
            'message' => 'Face login successful',
            'user' => $foundUser,
            'token' => $token,
        ]);

    } catch (\Throwable $e) {

        \Log::error("Face login error: " . $e->getMessage());

        return response()->json([
            'message' => 'Server error',
            'error' => $e->getMessage()
        ], 500);
    }
}

    public function AddCompany(Request $request)
    {
        $request->validate([
            'name' => 'string|required',
            'password' => 'string|required',
        ]);
        $user = Auth::user();
        // return $user;

        if ($user && $user->role_id == 1) {
            $data = [
                'name' => $request->name,
                'email' => $request->name.'@gmail.com',
                'password' => Hash::make($request->password),
                'role_id' => 3,
            ];
            if (User::where('name', $request->name)->first()) {
                return response()->json(['message' => 'this name already used'], 401);

            }
            User::create($data);

            return response()->json(['message' => 'Company added successfully', 'data' => $data], 201);
        }

        return response()->json(['message' => 'Unauthorized'], 403);
    }

    public function Addpharmacy(Request $request)
    {
        $request->validate([
            'name' => 'string|required',
            'password' => 'string|required',
            'location' => 'string|required',

        ]);
        $user = Auth::user();
        if ($user && $user->role_id == 1) {
            $data = [
                'name' => $request->name,
                'email' => $request->name.'@gmail.com',
                'location' => $request->location,
                'password' => Hash::make($request->password),
                'role_id' => 2,
            ];
            DB::beginTransaction();

            try {
                if (User::where('name', $request->name)->first()) {
                    return response()->json(['message' => 'this name already used'], 401);

                }
                $new_user = User::create($data);

                Stock::create([
                    'pharmacy_id' => $new_user->id,
                    'drug_id' => 1,
                    'quantity' => 10,
                    'price' => 300,
                ]);
                DB::commit();

                return response()->json(['message' => 'Company added successfully', 'data' => $data], 201);

            } catch (\Exception $e) {
                DB::rollBack();

                return response()->json(['message' => 'Error processing order: '.$e->getMessage()], 500);
            }
        }

        return response()->json(['message' => 'Unauthorized'], 403);
    }

    public function allcompany()
    {
        $user = Auth::user()->role_id;
        if ($user == 1) {
            $allcompany = User::where('role_id', '=', 3)->get();
            $data = [];
            foreach ($allcompany as $comp) {
                $all_drugs = [];

                $druge = Drug::where('user_id', $comp->id)->get();
                $drugs = $comp->drugs;

                foreach ($comp->drugs as $drug) {
                    $all_drugs[] = [
                        'name' => $drug->name,
                        'price' => $drug->price,
                        'image' => $drug->image,
                    ];
                }

                $data[] = [
                    'id' => $comp->id,
                    'name' => $comp->name,
                    'email' => $comp->email,
                    'location' => $comp->location,
                    'drug' => $all_drugs,
                    'drugs_num' => count($all_drugs),

                ];
            }

            return response()->json([
                'data' => $data,
            ]);

        }
    }

    public function allpharmacy()
    {
        $userRole = Auth::user()->role_id;

        if ($userRole == 1) {
            $allPharmacies = User::where('role_id', 2)->get();

            $result = [];
            foreach ($allPharmacies as $pharm) {

                $stock = Stock::where('pharmacy_id', $pharm->id)->get();
                $profitRecords = $pharm->sals;
                $totalProf = 0;
                $totalQuantity = 0;
                $total_Capital = 0;
                $number_of_medicines = 0;
                foreach ($profitRecords as $record) {
                    $totalProf += $record->profit;
                    $totalQuantity += $record->quantity;

                }
                foreach ($stock as $stockaya) {
                    $total_Capital += ($stockaya->quantity) * ($stockaya->price);
                    $number_of_medicines += $stockaya->quantity;

                }

                $result[] = [
                    'id' => $pharm->id,
                    'name' => $pharm->name,
                    'email' => $pharm->email,
                    'location' => $pharm->location,
                    'total_prof' => $totalProf,
                    'quantity_sales' => $totalQuantity,
                    'Capital' => $total_Capital,
                    'number_of_medicines' => $number_of_medicines,
                ];
            }

            return response()->json([
                'data' => $result,
            ]);
        }

        return response()->json([
            'message' => 'Unauthorized',
        ], 403);
    }

    public function deletepharmacy($id)
    {
        $user = Auth::user()->role_id;
        if ($user == 1) {
            $pharm = User::find($id);
            if (! $pharm) {
                return response()->json(['message' => 'not found'], 401);
            }
            $pharm->delete();

            return response()->json(['message' => 'delete successfully'], 200);
        }
    }

    public function details_pharmacy($id)
    {
        $userRole = Auth::user()->role_id;

        if ($userRole != 1) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        $pharm = User::where('id', $id)->where('role_id', 2)->first();

        if (! $pharm) {
            return response()->json([
                'message' => 'Pharmacy not found',
            ], 404);
        }

        $stock = Stock::where('pharmacy_id', $pharm->id)->get();
        $bills = Bill::where('pharmacy_id', $pharm->id)->get();

        $all_bills = [];

        foreach ($bills as $bill) {
            $all_bills[] = [
                'id' => $bill->id,
                'code' => $bill->code,
                'total_price' => $bill->total_price,
                'number_of_drugs' => $bill->number_of_drugs,
            ];
        }

        $profitRecords = $pharm->sals;

        $totalProf = 0;
        $totalQuantity = 0;
        $totalCapital = 0;
        $numberOfMedicines = 0;

        foreach ($profitRecords as $record) {
            $totalProf += $record->profit;
            $totalQuantity += $record->quantity;
        }

        foreach ($stock as $stockItem) {
            $totalCapital += $stockItem->quantity * $stockItem->price;
            $numberOfMedicines += $stockItem->quantity;
        }

        $data = [
            'id' => $pharm->id,
            'name' => $pharm->name,
            'email' => $pharm->email,
            'location' => $pharm->location,
            'total_prof' => $totalProf,
            'quantity_sales' => $totalQuantity,
            'capital' => $totalCapital,
            'number_of_medicines' => $numberOfMedicines,
            'bills' => $all_bills,
        ];

        return response()->json([
            'data' => $data,
        ]);
    }

    public function details_company($id)
    {
        $userRole = Auth::user()->role_id;

        if ($userRole != 1) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        $comp = User::where('id', $id)->where('role_id', 3)->first();

        if (! $comp) {
            return response()->json([
                'message' => 'Company not found',
            ], 404);
        }

        $all_drugs = [];

        foreach ($comp->drugs as $drug) {
            $all_drugs[] = [
                'name' => $drug->name,
                'price' => $drug->price,
                'image' => asset('storage/'.$drug->image),
            ];
        }

        return response()->json([
            'drugs' => $all_drugs,
        ], 200);
    }

    public function getinfo()
    {
        $user = Auth::user();

        if (! $user || $user->role_id != 1) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $comp = User::where('role_id', '=', 3)->count();
        $pharm = User::where('role_id', '=', 2)->count();
        // return $comp;
        $data = [
            'name' => $user->name,
            'email' => $user->email,
            'password' => $user->password,
            'num_of_company' => $comp,
            'num_of_pharmcy' => $pharm,
        ];

        return response()->json(
            $data
        );
    }

    public function updateAdmin(Request $request)
    {
        $user = Auth::user();

        if (! $user || $user->role_id != 1) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'name' => 'nullable|string',
            'email' => 'nullable|email',
            'password' => 'nullable|string|min:6',
        ]);

        if (User::where('email', $request->email)->where('id', '!=', $user->id)->exists()) {
            return response()->json(['message' => 'Email already used'], 400);
        }
        $data = [
            'name' => $request->filled('name') ? $request->name : $user->name,
            'email' => $request->filled('email') ? $request->email : $user->email,
            'password' => $request->filled('password') ? Hash::make($request->password) : $user->password,
        ];

        $user->update($data);

        return response()->json(['message' => 'Admin updated successfully', 'user' => $user], 200);
    }

    public function pharmacyProfit($pharmacy_id)
    {
        $userRole = Auth::user()->role_id;
        if ($userRole != 1) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }
        $sales = Sale::where('pharmacy_id', $pharmacy_id)->get();

        $monthlyProfits = $sales->groupBy(function ($sale) {
            return $sale->created_at->format('d-m');
        })->map(function ($monthSales) {
            return $monthSales->sum(function ($s) {
                return (float) $s->profit;
            });
        });

        return response()->json([
            'labels' => $monthlyProfits->keys(),
            'profits' => $monthlyProfits->values(),
        ]);
    }

    public function allPharmaciesProfit()
    {
        $userRole = Auth::user()->role_id;

        if ($userRole != 1) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        $pharmacies = User::where('role_id', 2)->get();

        $data = [];

        foreach ($pharmacies as $pharmacy) {
            $totalProfit = Sale::where('pharmacy_id', $pharmacy->id)
                ->sum('profit');

            $data[] = [
                'pharmacy_name' => $pharmacy->name,
                'profit' => (float) $totalProfit,
            ];
        }

        return response()->json([
            'labels' => array_column($data, 'pharmacy_name'),
            'profits' => array_column($data, 'profit'),
        ]);
    }

    public function getinfobill(Request $request)
    {
        $user = Auth::user();
        if (! $user) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $request->validate([
            'bills_id' => 'required|array',
            'bills_id.*' => 'required',
        ]);

        $bills_id = $request->input('bills_id');
        $bill_details = [];
        foreach ($bills_id as $bill) {
            $bill_info = Bill::find($bill);
            if (! $bill_info) {
                continue;
            }
            $bill_details[] = [
                'total_price' => $bill_info->total_price,
                'number_of_drugs' => $bill_info->number_of_drugs,
                'name_of_drug' => $bill_info->name_of_drug,
                'code' => $bill_info->code,
                'name_of_pharmacy' => $user->name,
            ];
        }

        return response()->json([
            'bills' => $bill_details,
        ], 200);
    }
}
