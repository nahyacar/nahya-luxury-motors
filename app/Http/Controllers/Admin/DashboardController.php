<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = now();

        $stats = [
            'total_cars' => Car::count(),
            'available_cars' => Car::where('status', 'available')->count(),
            'reserved_cars' => Car::where('status', 'reserved')->count(),
            'sold_cars' => Car::where('status', 'sold')->count(),
            'customers' => Customer::count(),
            'sales' => Sale::count(),
            'revenue' => (float) Sale::sum('total_amount'),
            'month_revenue' => (float) Sale::whereYear('sale_date', $today->year)->whereMonth('sale_date', $today->month)->sum('total_amount'),
            'inventory_value' => (float) Car::where('status', '!=', 'sold')->sum('price'),
            'new_inquiries' => Inquiry::where('status', 'new')->count(),
        ];

        $recentSales = DB::table('v_sales_summary')->latest('sale_date')->limit(6)->get();
        $monthly = DB::table('v_monthly_sales')->orderByDesc('period')->limit(6)->get();
        $topBrands = DB::table('v_inventory_value')->limit(6)->get();

        return view('admin.dashboard', compact('stats', 'recentSales', 'monthly', 'topBrands'));
    }
}
