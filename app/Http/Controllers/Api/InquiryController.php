<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\InquiryResource;
use App\Models\Inquiry;
use App\Rules\IsraeliPhone;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class InquiryController extends ApiController
{
    public function index(Request $request)
    {
        $inquiries = Inquiry::query()
            ->with('car')
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->latest()
            ->paginate((int) $request->query('per_page', 15));

        return $this->paginated($inquiries, InquiryResource::class);
    }

    public function store(Request $request)
    {
        set_audit_context();

        $request->merge(['phone' => normalize_phone($request->input('phone'))]);

        $data = $request->validate([
            'car_id' => ['nullable', 'exists:cars,id'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:160'],
            'phone' => ['required', 'string', new IsraeliPhone],
            'preferred_contact_time' => ['nullable', 'in:today,tomorrow,morning,afternoon,evening'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $inquiry = Inquiry::create($data);

        return $this->ok(new InquiryResource($inquiry->load('car')), 'Inquiry submitted', 201);
    }

    public function updateStatus(Request $request, Inquiry $inquiry)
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

        return $this->ok(new InquiryResource($inquiry), 'Status updated');
    }
}
