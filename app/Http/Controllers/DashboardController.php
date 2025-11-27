<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\Product;
use App\Models\Customer;
use App\Models\TransactionDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $today = today();
        $thisMonth = now()->startOfMonth();

        // Today's sales
        $todaySales = Transaction::whereDate('transaction_date', $today)
            ->where('status', 'completed')
            ->sum('total');

        $todayTransactions = Transaction::whereDate('transaction_date', $today)
            ->where('status', 'completed')
            ->count();

        // This month sales
        $monthSales = Transaction::where('transaction_date', '>=', $thisMonth)
            ->where('status', 'completed')
            ->sum('total');

        $monthTransactions = Transaction::where('transaction_date', '>=', $thisMonth)
            ->where('status', 'completed')
            ->count();

        // Low stock products
        $lowStockCount = Product::whereRaw('stock <= min_stock')
            ->where('is_active', true)
            ->count();

        // Total customers
        $totalCustomers = Customer::where('is_active', true)->count();

        // Top selling products (this month)
        $topProducts = TransactionDetail::with('product')
            ->whereHas('transaction', function($q) use ($thisMonth) {
                $q->where('transaction_date', '>=', $thisMonth)
                  ->where('status', 'completed');
            })
            ->select('product_id', DB::raw('SUM(quantity) as total_quantity'), DB::raw('SUM(total) as total_sales'))
            ->groupBy('product_id')
            ->orderBy('total_quantity', 'desc')
            ->limit(5)
            ->get();

        // Recent transactions
        $recentTransactions = Transaction::with(['user', 'customer'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        // Sales chart data (last 7 days)
        $salesChart = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = today()->subDays($i);
            $sales = Transaction::whereDate('transaction_date', $date)
                ->where('status', 'completed')
                ->sum('total');
            
            $salesChart[] = [
                'date' => $date->format('Y-m-d'),
                'sales' => $sales
            ];
        }

        return response()->json([
            'today' => [
                'sales' => $todaySales,
                'transactions' => $todayTransactions,
            ],
            'month' => [
                'sales' => $monthSales,
                'transactions' => $monthTransactions,
            ],
            'low_stock_count' => $lowStockCount,
            'total_customers' => $totalCustomers,
            'top_products' => $topProducts,
            'recent_transactions' => $recentTransactions,
            'sales_chart' => $salesChart,
        ]);
    }
}
