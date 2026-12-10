<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Rules\IsraeliPhone;
use Illuminate\Http\Request;

class LeadController extends Controller
{
    public function storeInquiry(Request $request)
    {
        $request->merge([
            'phone' => normalize_phone($request->input('phone')),
        ]);

        $data = $request->validate([
            'car_id' => ['nullable', 'exists:cars,id'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:160'],
            'phone' => ['required', 'string', new IsraeliPhone],
            'preferred_contact_time' => ['nullable', 'in:today,tomorrow,morning,afternoon,evening'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        set_audit_context();

        Inquiry::create($data);

        return back()->with('success', __('ui.flash.inquiry_sent'));
    }
}
