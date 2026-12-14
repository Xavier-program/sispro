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

    public function edit(Company $company)
    {
        $owner = $company->users()->where('role', 'owner')->first();

        return view('superadmin.company-edit', compact('company', 'owner'));
    }

    public function update(Request $request, Company $company)
    {
        $owner = $company->users()->where('role', 'owner')->firstOrFail();

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'rfc' => ['nullable', 'string', 'max:13'],
            'phone' => ['nullable', 'string', 'max:30'],
            'company_email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'next_payment_date' => ['nullable', 'date'],
            'owner_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $owner->id],
            'password' => ['nullable', 'confirmed', Password::min(8)],
            'active' => ['nullable', 'boolean'],
        ]);

        $company->update([
            'name' => $validated['company_name'],
            'legal_name' => $validated['legal_name'] ?? null,
            'rfc' => isset($validated['rfc']) ? strtoupper($validated['rfc']) : null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['company_email'] ?? null,
            'address' => $validated['address'] ?? null,
            'next_payment_date' => $validated['next_payment_date'] ?? null,
            'active' => $request->boolean('active'),
        ]);

        $ownerData = [
            'name' => $validated['owner_name'],
            'email' => $validated['email'],
        ];

        if (!empty($validated['password'])) {
            $ownerData['password'] = Hash::make($validated['password']);
        }

        $owner->update($ownerData);
        $company->syncBillingFee();

        return redirect()
            ->route('superadmin.companies.index')
            ->with('success', 'Información de la empresa y propietario actualizada correctamente.');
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

        $debtBeforePayment = $company->billingDebtSummary();

        if ($debtBeforePayment['total_debt'] > 0
            && (float) $validated['amount'] < $debtBeforePayment['total_debt']) {
            return redirect()
                ->route('superadmin.companies.index')
                ->withErrors([
                    'payment' => 'La liquidación debe cubrir los pagos atrasados más el 30% administrativo.',
                ]);
        }

        DB::transaction(function () use ($company, $validated, $paidForMonth, $debtBeforePayment) {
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

            $dueDay = $company->next_payment_date
                ? $company->next_payment_date->day
                : $paidForMonth->day;

            $nextDate = $paidForMonth->copy()->addMonth();
            $nextDate = $nextDate->day(min($dueDay, $nextDate->daysInMonth));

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
