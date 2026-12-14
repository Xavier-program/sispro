<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CompanyRegistrationController extends Controller
{
    public function create()
    {
        return view('auth.company-register');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'rfc' => ['nullable', 'string', 'max:13'],
            'phone' => ['nullable', 'string', 'max:30'],
            'company_email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],

            'owner_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => [
                'required',
                'confirmed',
                Password::min(8),
            ],
            'accept_terms' => ['required', 'accepted'],
            'accept_privacy' => ['required', 'accepted'],
        ]);

        $user = DB::transaction(function () use ($validated) {

            $company = Company::create([
                'name' => $validated['company_name'],
                'legal_name' => $validated['legal_name'] ?? null,
                'rfc' => isset($validated['rfc'])
                    ? strtoupper($validated['rfc'])
                    : null,
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['company_email'] ?? null,
                'address' => $validated['address'] ?? null,
                'active' => true,
                'terminal_token' => Str::random(64),
                'legal_terms_accepted_at' => now(),
                'legal_terms_version' => '1.0',
                'privacy_notice_accepted_at' => now(),
                'privacy_notice_version' => '1.0',
                'legal_accepted_by_ip' => request()->ip(),
            ]);

            return User::create([
                'name' => $validated['owner_name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'company_id' => $company->id,
                'role' => 'owner',
            ]);
        });

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()
            ->route('dashboard')
            ->with('success', '¡Tu empresa se ha registrado correctamente!');
    }
}
