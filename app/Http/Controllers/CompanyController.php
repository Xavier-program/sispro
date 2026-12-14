<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rules\Password;

class CompanyController extends Controller
{
    public function index()
    {
        $companies = Company::withCount([
                'users',
                'employees',
                'employees as active_employees_count' => fn ($query) => $query->where('active', true),
            ])
            ->orderBy('name')
            ->paginate(15);

        $companies->getCollection()->each(function (Company $company) {
            $company->syncBillingFee();
        });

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
            'next_payment_date' => ['nullable', 'date'],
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
                'next_payment_date' => $validated['next_payment_date'] ?? null,
            ]);

            $company->syncBillingFee();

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

    public function updateBilling(Request $request, Company $company)
    {
        $validated = $request->validate([
            'next_payment_date' => ['required', 'date'],
        ]);

        $company->syncBillingFee();

        $company->update([
            'next_payment_date' => $validated['next_payment_date'],
        ]);

        return redirect()
            ->route('superadmin.companies.index')
            ->with('success', 'Fecha de cobro actualizada correctamente.');
    }

    public function registerPayment(Request $request, Company $company)
    {
        $validated = $request->validate([
            'paid_for_month' => ['required', 'date'],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $paidForMonth = Carbon::parse($validated['paid_for_month'])->startOfMonth();

        DB::transaction(function () use ($company, $validated, $paidForMonth) {
            $company->payments()->updateOrCreate(
                ['paid_for_month' => $paidForMonth->format('Y-m-d')],
                [
                    'payment_date' => $validated['payment_date'],
                    'amount' => $validated['amount'],
                    'notes' => $validated['notes'] ?? null,
                ]
            );

            $company->syncBillingFee();

            $company->update([
                'last_payment_date' => $validated['payment_date'],
            ]);

            $nextDate = $company->next_payment_date
                ? Carbon::parse($company->next_payment_date)->addMonth()
                : $paidForMonth->copy()->addMonth();

            $company->update([
                'next_payment_date' => $nextDate->format('Y-m-d'),
            ]);
        });

        return redirect()
            ->route('superadmin.companies.index')
            ->with('success', 'Pago mensual registrado correctamente.');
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
