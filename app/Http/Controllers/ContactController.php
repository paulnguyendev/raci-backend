<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use Illuminate\Http\JsonResponse;

class ContactController extends Controller
{
    /**
     * Get all contacts.
     */
    public function index(): JsonResponse
    {
        $contacts = Contact::select('id', 'display_name', 'channel', 'channel_uid', 'note')
            ->orderBy('display_name')
            ->get();

        return response()->json([
            'data' => $contacts,
        ]);
    }

    /**
     * Get a specific contact.
     */
    public function show(Contact $contact): JsonResponse
    {
        return response()->json([
            'data' => $contact->only(['id', 'display_name', 'channel', 'channel_uid', 'note']),
        ]);
    }
}

