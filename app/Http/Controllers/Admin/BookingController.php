<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $inquiries = Inquiry::with('car')->latest()->paginate(10)->withQueryString();

        return view('admin.bookings.index', compact('inquiries'));
    }

    public function updateInquiry(Request $request, Inquiry $inquiry)
    {
        $data = $request->validate([
            'status' => ['required', 'in:new,read,replied'],
        ]);

        $oldStatus = $inquiry->status;
        $inquiry->update($data);

        ActivityLogger::log(
            'UPDATE',
            'inquiries',
            $inquiry->id,
            ['status' => $oldStatus],
            ['status' => $inquiry->status],
            'ui.activity.descriptions.inquiry_updated', ['name' => $inquiry->name],
        );

        return back()->with('success', __('ui.flash.inquiry_updated'));
    }
}
