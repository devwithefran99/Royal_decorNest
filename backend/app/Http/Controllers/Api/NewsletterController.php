<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Saves an email from the newsletter form on the home page. */
class NewsletterController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        // Hidden "website" field: people never fill it, spam bots do. Pretend it worked.
        if (blank($request->input('website'))) {
            $data = $request->validate(['email' => ['required', 'string', 'email:filter', 'max:255']], [
                'email.required' => 'Please enter your email.',
                'email.email' => 'Please enter a valid email.',
            ]);

            NewsletterSubscriber::firstOrCreate(['email' => mb_strtolower(trim($data['email']))]);
        }

        // The same answer for an email already on the list, so nobody can test who is
        return response()->json(['message' => 'Subscribed'], 201);
    }
}
