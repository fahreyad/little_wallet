<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Investor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvestorController extends Controller
{
    public function index(Request $request): View
    {
        $query = Investor::withCount('incomeSources')
            ->withSum('incomeSources as total_invested', 'income_source_investor.invested_amount')
            ->orderBy('name');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $investors = $query->paginate(20)->withQueryString();

        return view('admin.investors.index', compact('investors'));
    }

    public function create(): View
    {
        return view('admin.investors.create');
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $this->validateInvestor($request);
        $validated['is_active'] = $request->boolean('is_active', true);

        $investor = Investor::create($validated);

        if ($request->wantsJson()) {
            return response()->json(['id' => $investor->id, 'name' => $investor->name], 201);
        }

        return redirect()->route('investors.show', $investor)->with('success', 'Investor created successfully.');
    }

    public function show(Investor $investor): View
    {
        $investor->load(['incomeSources' => fn ($q) => $q->orderBy('name')]);

        return view('admin.investors.show', compact('investor'));
    }

    public function edit(Investor $investor): View
    {
        return view('admin.investors.edit', compact('investor'));
    }

    public function update(Request $request, Investor $investor): RedirectResponse
    {
        $validated = $this->validateInvestor($request);
        $validated['is_active'] = $request->boolean('is_active', false);

        $investor->update($validated);

        return redirect()->route('investors.show', $investor)->with('success', 'Investor updated successfully.');
    }

    public function destroy(Investor $investor): RedirectResponse
    {
        $investor->delete();

        return redirect()->route('investors.index')->with('success', 'Investor deleted successfully.');
    }

    private function validateInvestor(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'notes' => 'nullable|string',
            'is_active' => 'boolean',
        ]);
    }
}
