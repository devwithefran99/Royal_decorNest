<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Customer;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Saves a message from the website's Contact page for the admin inbox. */
class ContactMessageController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        // Hidden "website" field: people never fill it, spam bots do. Pretend it worked.
        if (filled($request->input('website'))) {
            return response()->json(['message' => 'Message sent'], 201);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'message' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'name.required' => 'Please enter your name.',
            'phone.required' => 'Please enter your mobile number.',
            'email.email' => 'Please enter a valid email, or leave it empty.',
            'message.required' => 'Please write your message.',
            'message.min' => 'Please write a little more so we can help.',
            'message.max' => 'Please keep the message under 2000 characters.',
        ]);

        $phone = Phone::normalize($data['phone']);

        if (! $phone) {
            throw ValidationException::withMessages([
                'phone' => ['Please enter a valid mobile number, e.g. 01712345678.'],
            ]);
        }

        $email = filled($data['email'] ?? null) ? mb_strtolower(trim($data['email'])) : null;

        ContactMessage::create([
            'customer_id' => Customer::query()
                ->where('phone', $phone)
                ->when($email, fn ($q) => $q->orWhere('email', $email))
                ->value('id'),
            'name' => trim($data['name']),
            'phone' => $phone,
            'email' => $email,
            'message' => trim($data['message']),
            'ip_address' => $request->ip(),
        ]);

        return response()->json(['message' => 'Message sent'], 201);
    }
}
