<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSubscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    /** Stores the address once (lower-cased). An address already on the list gets the same answer as a new one. */
    public function subscribe(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'string', 'email', 'max:254']]);

        NewsletterSubscriber::firstOrCreate(
            ['email' => mb_strtolower(trim($data['email']))],
            ['ip_address' => $request->ip()],
        );

        return response()->json(['status' => 'subscribed']);
    }
}
