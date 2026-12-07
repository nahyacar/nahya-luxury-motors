<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $year = (int) $request->query('year', now()->year);
        $month = (int) $request->query('month', now()->month);

        $inventory = DB::table('v_inventory_value')->get();
        $monthly = DB::table('v_monthly_sales')->orderByDesc('period')->get();
        $procedureResult = DB::connection()->getDriverName() === 'pgsql'
            ? (DB::select('SELECT * FROM sp_monthly_report(?, ?)', [$year, $month])[0] ?? null)
            : (DB::select('CALL sp_monthly_report(?, ?)', [$year, $month])[0] ?? null);
        $topCustomers = DB::table('v_customer_purchases')->orderByDesc('total_spent')->limit(10)->get();
        $auditLogs = AuditLog::with('user')->latest('id')->limit(15)->get();

        return view('admin.reports.index', compact(
            'inventory', 'monthly', 'procedureResult', 'year', 'month', 'topCustomers', 'auditLogs'
        ));
    }
}
