<?php

namespace App\Http\Controllers\Social;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileSetupController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('social/ProfileSetup');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'first_name'     => ['nullable', 'string', 'max:100'],
            'last_name'      => ['nullable', 'string', 'max:100'],
            'middle_name'    => ['nullable', 'string', 'max:100'],
            'birth_date'     => ['nullable', 'date_format:Y-m-d', 'before:today', 'after:1923-12-31'],
            'location'       => ['nullable', 'string', 'max:200'],
            'profession'     => ['nullable', 'string', 'max:100'],
            'workplace'      => ['nullable', 'string', 'max:200'],
            'marital_status' => ['nullable', 'string', 'in:single,in_relationship,engaged,married,divorced,widowed,complicated'],
        ]);

        $request->user()->fill($validated)->save();

        return redirect()->route('feed');
    }
}
