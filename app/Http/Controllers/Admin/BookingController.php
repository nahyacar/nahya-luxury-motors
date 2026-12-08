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

    /**
     * Save the status of every inquiry in one submit.
     */
    public function updateInquiries(Request $request)
    {
        $statuses = $request->validate([
            'statuses' => ['required', 'array'],
            'statuses.*' => ['required', 'in:new,read,replied'],
        ])['statuses'];

        $inquiries = Inquiry::whereIn('id', array_keys($statuses))->get()->keyBy('id');
        $updated = 0;

        foreach ($statuses as $id => $status) {
            $inquiry = $inquiries->get((int) $id);

            if (! $inquiry || $inquiry->status === $status) {
                continue;
            }

            $oldStatus = $inquiry->status;
            $inquiry->update(['status' => $status]);

            ActivityLogger::log(
                'UPDATE',
                'inquiries',
                $inquiry->id,
                ['status' => $oldStatus],
                ['status' => $inquiry->status],
                'ui.activity.descriptions.inquiry_updated', ['name' => $inquiry->name],
            );

            $updated++;
        }

        if ($updated === 0) {
            return back()->with('success', __('ui.flash.inquiries_no_changes'));
        }

        return back()->with('success', __('ui.flash.inquiries_updated'));
    }
}
