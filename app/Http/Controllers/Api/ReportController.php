<?php

namespace App\Http\Controllers\Api;

use App\Models\AuditLog;
use App\Models\Car;
use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends ApiController
{
    public function dashboard()
    {
        $revenue = (float) Sale::sum('total_amount');
        $monthRevenue = (float) Sale::whereYear('sale_date', now()->year)
            ->whereMonth('sale_date', now()->month)
            ->sum('total_amount');

        return $this->ok([
            'total_cars' => Car::count(),
            'available_cars' => Car::where('status', 'available')->count(),
            'reserved_cars' => Car::where('status', 'reserved')->count(),
            'sold_cars' => Car::where('status', 'sold')->count(),
            'total_customers' => Customer::count(),
            'total_sales' => Sale::count(),
            'total_revenue' => $revenue,
            'month_revenue' => $monthRevenue,
            'new_inquiries' => Inquiry::where('status', 'new')->count(),
            'inventory_value' => (float) Car::where('status', '!=', 'sold')->sum('price'),
            'monthly_sales' => DB::table('v_monthly_sales')->orderBy('period')->limit(12)->get(),
            'top_brands' => DB::table('v_inventory_value')->limit(5)->get(),
            'recent_sales' => DB::table('v_sales_summary')->latest('sale_date')->limit(5)->get(),
        ]);
    }

    public function inventory()
    {
        return $this->ok(DB::table('v_inventory_value')->get());
    }

    public function salesSummary(Request $request)
    {
        $query = DB::table('v_sales_summary')
            ->when($request->query('search'), function ($q, $term) {
                $q->where(function ($inner) use ($term) {
                    $inner->where('invoice_no', 'like', "%{$term}%")
                        ->orWhere('customer_name', 'like', "%{$term}%")
                        ->orWhere('car_title', 'like', "%{$term}%");
                });
            })
            ->latest('sale_date');

        return $this->ok($query->paginate((int) $request->query('per_page', 15)));
    }

    public function monthly()
    {
        return $this->ok(DB::table('v_monthly_sales')->orderBy('period')->get());
    }

    public function monthlyProcedure(Request $request)
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $result = DB::connection()->getDriverName() === 'pgsql'
            ? DB::select('SELECT * FROM sp_monthly_report(?, ?)', [$data['year'], $data['month']])
            : DB::select('CALL sp_monthly_report(?, ?)', [$data['year'], $data['month']]);

        return $this->ok($result[0] ?? null);
    }

    public function brandStock(int $brandId)
    {
        $result = DB::connection()->getDriverName() === 'pgsql'
            ? DB::select('SELECT * FROM sp_brand_stock(?)', [$brandId])
            : DB::select('CALL sp_brand_stock(?)', [$brandId]);

        return $this->ok($result[0] ?? null);
    }

    public function customerPurchases()
    {
        return $this->ok(DB::table('v_customer_purchases')->orderByDesc('total_spent')->get());
    }

    public function auditLogs(Request $request)
    {
        $logs = AuditLog::query()
            ->latest('id')
            ->paginate((int) $request->query('per_page', 20));

        return $this->ok($logs);
    }
}
