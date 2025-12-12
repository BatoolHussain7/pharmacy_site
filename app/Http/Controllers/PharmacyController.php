<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\Drug;
use App\Models\Order;
use App\Models\Sale;
use App\Models\Stock;
use App\Models\User;
use App\Notifications\FillStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

class PharmacyController extends Controller
{
    public function order_drug(Request $request)
    {
        $user = Auth::user();

        if ($user->role_id != 2) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'drug_id' => 'required|integer',
            'quantity' => 'required|integer|min:1',
        ]);

        $drug = Drug::find($request->drug_id);
        if (! $drug) {
            return response()->json(['message' => 'Drug not found'], 404);
        }

        $order = Order::create([
            'quantity' => $request->quantity,
            'drug_id' => $request->drug_id,
            'pharmacy_id' => $user->id,
            'stock_id' => $user->stock->id,
            'price' => $drug->price,
        ]);

        $stock = Stock::where('pharmacy_id', $user->id)
            ->where('drug_id', $request->drug_id)
            ->first();

        if ($stock) {
            $stock->quantity += $request->quantity;
        } else {
            $stock = new Stock;
            $stock->pharmacy_id = $user->id;
            $stock->drug_id = $request->drug_id;
            $stock->quantity = $request->quantity;
            $stock->price = $drug->price;
        }

        $stock->save();

        return response()->json([
            'message' => 'Order created successfully',
            'order' => $order,
            'stock' => $stock,
        ]);
    }

    public function sale_drug(Request $request)
    {
        $user = Auth::user();

        if ($user->role_id != 2) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'drug_id' => 'required|integer',
            'quantity' => 'required|integer|min:1',
        ]);
        try {
            DB::beginTransaction();

            $drug = Stock::where('pharmacy_id', $user->id)
                ->where('drug_id', $request->drug_id)
                ->first();
            if (! $drug) {
                DB::rollBack();

                return response()->json(['message' => 'Drug not found'], 404);
            }
            if ($request->quantity > $drug->quantity || $drug->quantity == 0) {
                DB::rollBack();

                return response()->json(['message' => 'the quantity not enough'], 401);
            }

            $drug->quantity -= $request->quantity;
            $drug->save();
            $drugInfo = Drug::find($request->drug_id);
            $prof = ($drugInfo->price * 0.10) * $request->quantity;

            $sale = new Sale;
            $sale->stock_id = $user->stock->id;
            $sale->pharmacy_id = $user->id;
            $sale->quantity = $request->quantity;
            $sale->drug_id = $request->drug_id;
            $sale->profit = $prof;
            $sale->save();

            DB::commit();
            $drug_name = Drug::find($request->drug_id);

            if ($drug->quantity <= 1) {
                $drug_name = $drug_name->name;
                Notification::send($user, new FillStock($drug_name));

                $autoRequest = new \Illuminate\Http\Request;
                $autoRequest->replace([
                    'drug_id' => $request->drug_id,
                    'quantity' => 10,
                ]);

                $this->order_drug($autoRequest);
            }

            return response()->json([
                'message' => 'Successfully sold',
                'sale' => $sale,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Error occurred during sale process',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function sale_drug_array(Request $request)
    {
        $user = Auth::user();

        if ($user->role_id != 2) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'drug_id' => 'required|array',
            'drug_id.*' => 'required|integer',
            'quantity' => 'required|array',
            'quantity.*' => 'required|integer|min:1',
        ]);

        $drug_arr = $request->drug_id;
        $quantity_arr = $request->quantity;

        $total_profit = 0;
        $total_price = 0;

        try {
            DB::beginTransaction();

            $invoiceNumber = 'INV-'.time().'-'.rand(1000, 9999);
            foreach ($drug_arr as $index => $drugId) {

                $stock = Stock::where('pharmacy_id', $user->id)
                    ->where('drug_id', $drugId)
                    ->first();

                if (! $stock) {
                    DB::rollBack();

                    return response()->json(['message' => 'Drug not found'], 404);
                }

                $qty = $quantity_arr[$index];

                if ($qty > $stock->quantity) {
                    DB::rollBack();

                    return response()->json(['message' => 'Quantity not enough'], 401);
                }

                $stock->quantity -= $qty;
                $stock->save();

                $drugInfo = Drug::find($drugId);

                $profit = ($drugInfo->price * 0.10) * $qty;
                $total_profit += $profit;

                $sale = new Sale;
                $sale->stock_id = $stock->id;
                $sale->pharmacy_id = $user->id;
                $sale->drug_id = $drugId;
                $sale->quantity = $qty;
                $sale->profit = $profit;
                $sale->code = $invoiceNumber;
                $sale->save();

                $total_price += ($drugInfo->price * $qty);

                if ($stock->quantity <= 1) {

                    Notification::send($user, new FillStock($drugInfo->name));

                    $autoRequest = new \Illuminate\Http\Request;
                    $autoRequest->replace([
                        'drug_id' => $drugId,
                        'quantity' => 10,
                    ]);

                    $this->order_drug($autoRequest);
                }
            }

            $total_num = array_sum($quantity_arr);

            // return $total_price + $total_profit;
            $bill = new Bill;
            $bill->number_of_drugs = $total_num;
            $bill->code = $invoiceNumber;
            $bill->pharmacy_id = $user->id;
            $bill->total_price = $total_price + $total_profit;
            $bill->name_of_drug = $drugInfo->name;
            $bill->save();

            DB::commit();

            return response()->json([
                'message' => 'Successfully sold',
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Error occurred during sale process',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getinfo()
    {
        $user = Auth::user();

        if (! $user || $user->role_id != 2) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $items = Stock::where('pharmacy_id', $user->id)->get();

        $drugs = [];

        foreach ($items as $item) {
            $drug = Drug::find($item->drug_id);

            if (! $drug) {
                continue;
            }

            $drugs[] = [
                'id' => $item->drug_id,
                'name' => $drug->name,
                'image' => $drug->image,
                'quantity' => $item->quantity,
                'price' => $item->price,
            ];
        }

        // $bills = $user->bills()->orderBy('id', 'DESC')->get(['id','code','number_of_drugs','total_price','created_at']);
        $bills = Bill::where('pharmacy_id', $user->id)->get();

        return response()->json([
            'name' => $user->name,
            'email' => $user->email,
            'location' => $user->location,
            'drugs' => $drugs,
            'bills' => $bills,
        ]);
    }

    public function updatecompany(Request $request)
    {
        if (! Auth::check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }
        $user = Auth::user();

        if (! $user || $user->role_id != 2) {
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

        $stocks = Stock::where('pharmacy_id', $user->id)->get();

        $results = [];

        foreach ($stocks as $stock) {
            $drug = Drug::where('id', $stock->drug_id)
                ->where('name', 'LIKE', '%'.$query.'%')
                ->first();

            if ($drug) {
                $user_name = optional(User::find($drug->user_id))->name ?? null;

                $results[] = [
                    'id' => $drug->id,
                    'name' => $drug->name,
                    'price' => $drug->price,
                    'image' => $drug->image,
                    'quantity' => $stock->quantity,
                    'user_name' => $user_name,
                ];
            }
        }

        return response()->json([
            'results' => $results,
        ]);
    }

    public function getdrugs()
    {
        $user = Auth::user();

        if (! $user || $user->role_id != 2) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $data = [];
        $drugs = Drug::all();
        foreach ($drugs as $drug) {
            $user = User::find($drug->user_id);
            $data[] = [
                'id' => $drug->id,
                'name' => $drug->name,
                'price' => $drug->price,
                'image' => $drug->image,
                'user_id' => $drug->user_id,
                'user_name' => $user ? $user->name : null,
            ];

        }

        return response()->json(
            $data
        );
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

    public function notification()
    {
        $user = Auth::user();
        $messages = [];

        foreach ($user->notifications as $notification) {
            $messages[] = [
                'message' => is_array($notification->data)
                    ? implode(' ', $notification->data)
                    : $notification->data,
                'is_read' => $notification->read_at ? true : false,
            ];
        }

        return response()->json([
            'data' => $messages,
        ]);
    }

    public function notification_read()
    {
        $user = Auth::user();
        $user->unreadNotifications->markAsRead();

        return response()->json([
            'message' => 'all notification is readen',
        ]);
    }

    public function count_notification()
    {
        $user = Auth::user();

        $count = $user->unreadNotifications->count();

        return response()->json([
            'data' => $count,
        ]);
    }
}
