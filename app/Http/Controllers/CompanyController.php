<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CompanyController extends Controller
{
    public function index()
    {
        $companies = Company::withCount(['users', 'employees'])
            ->orderBy('name')
            ->paginate(15);

        return view('superadmin.companies', compact('companies'));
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
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        DB::transaction(function () use ($validated) {
            $company = Company::create([
                'name' => $validated['company_name'],
                'legal_name' => $validated['legal_name'] ?? null,
                'rfc' => isset($validated['rfc']) ? strtoupper($validated['rfc']) : null,
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['company_email'] ?? null,
                'address' => $validated['address'] ?? null,
                'active' => true,
                'terminal_token' => Str::random(64),
            ]);

            User::create([
                'name' => $validated['owner_name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'company_id' => $company->id,
                'role' => 'owner',
            ]);
        });

        return redirect()
            ->route('superadmin.companies.index')
            ->with('success', 'Empresa y propietario registrados correctamente.');
    }

    public function toggle(Company $company)
    {
        $company->update(['active' => !$company->active]);

        return redirect()
            ->route('superadmin.companies.index')
            ->with('success', $company->active
                ? 'Empresa activada correctamente.'
                : 'Empresa desactivada correctamente.');
    }
}
