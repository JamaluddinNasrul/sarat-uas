<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\Product;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $query = Transaction::with(['user', 'customer', 'details.product']);

        // Filter by date range
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('transaction_date', [$request->start_date, $request->end_date]);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by cashier
        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Search by invoice
        if ($request->has('search')) {
            $query->where('invoice_number', 'like', "%{$request->search}%");
        }

        $transactions = $query->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 15);

        return response()->json($transactions);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'customer_id' => 'nullable|exists:customers,id',
            'payment_method' => 'required|in:cash,debit,credit,e-wallet',
            'payment_amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.discount' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        DB::beginTransaction();
        try {
            // Calculate totals
            $subtotal = 0;
            $totalDiscount = 0;
            $items = [];

            foreach ($request->items as $item) {
                $product = Product::findOrFail($item['product_id']);

                // Check stock
                if ($product->stock < $item['quantity']) {
                    throw new \Exception("Insufficient stock for product: {$product->name}");
                }

                $itemSubtotal = $product->price * $item['quantity'];
                $itemDiscount = $item['discount'] ?? 0;
                $itemTotal = $itemSubtotal - $itemDiscount;

                $subtotal += $itemSubtotal;
                $totalDiscount += $itemDiscount;

                $items[] = [
                    'product' => $product,
                    'quantity' => $item['quantity'],
                    'price' => $product->price,
                    'subtotal' => $itemSubtotal,
                    'discount' => $itemDiscount,
                    'total' => $itemTotal,
                ];

                // Update stock
                $product->decrement('stock', $item['quantity']);
            }

            $tax = $subtotal * 0.11; // 11% tax
            $total = $subtotal - $totalDiscount + $tax;
            $changeAmount = $request->payment_amount - $total;

            if ($changeAmount < 0) {
                throw new \Exception("Payment amount is insufficient");
            }

            // Create transaction
            $transaction = Transaction::create([
                'invoice_number' => Transaction::generateInvoiceNumber(),
                'user_id' => $request->user_id,
                'customer_id' => $request->customer_id,
                'subtotal' => $subtotal,
                'discount' => $totalDiscount,
                'tax' => $tax,
                'total' => $total,
                'payment_method' => $request->payment_method,
                'payment_amount' => $request->payment_amount,
                'change_amount' => $changeAmount,
                'status' => 'completed',
                'notes' => $request->notes,
                'transaction_date' => now(),
            ]);

            // Create transaction details
            foreach ($items as $item) {
                TransactionDetail::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $item['product']->id,
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'subtotal' => $item['subtotal'],
                    'discount' => $item['discount'],
                    'total' => $item['total'],
                ]);
            }

            // Update customer points if customer exists
            if ($request->customer_id) {
                $customer = Customer::find($request->customer_id);
                $customer->addPoints($total);
            }

            DB::commit();

            return response()->json([
                'message' => 'Transaction created successfully',
                'data' => $transaction->load(['details.product', 'customer'])
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Transaction failed',
                'error' => $e->getMessage()
            ], 422);
        }
    }

    public function show($id)
    {
        $transaction = Transaction::with(['user', 'customer', 'details.product'])
            ->findOrFail($id);
        return response()->json($transaction);
    }

    public function todaySales()
    {
        $today = today();
        
        $sales = Transaction::whereDate('transaction_date', $today)
            ->where('status', 'completed')
            ->get();

        return response()->json([
            'total_transactions' => $sales->count(),
            'total_revenue' => $sales->sum('total'),
            'total_items_sold' => $sales->sum(function($t) {
                return $t->totalItems();
            }),
        ]);
    }

    public function salesReport(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $transactions = Transaction::with('details.product')
            ->whereBetween('transaction_date', [$request->start_date, $request->end_date])
            ->where('status', 'completed')
            ->get();

        $totalRevenue = $transactions->sum('total');
        $totalTransactions = $transactions->count();
        $totalItemsSold = $transactions->sum(function($t) {
            return $t->totalItems();
        });

        // Top selling products
        $topProducts = TransactionDetail::with('product')
            ->whereHas('transaction', function($q) use ($request) {
                $q->whereBetween('transaction_date', [$request->start_date, $request->end_date])
                  ->where('status', 'completed');
            })
            ->select('product_id', DB::raw('SUM(quantity) as total_quantity'), DB::raw('SUM(total) as total_sales'))
            ->groupBy('product_id')
            ->orderBy('total_quantity', 'desc')
            ->limit(10)
            ->get();

        return response()->json([
            'total_revenue' => $totalRevenue,
            'total_transactions' => $totalTransactions,
            'total_items_sold' => $totalItemsSold,
            'average_transaction' => $totalTransactions > 0 ? $totalRevenue / $totalTransactions : 0,
            'top_products' => $topProducts,
        ]);
    }
}
