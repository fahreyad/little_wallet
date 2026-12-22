@extends('layouts.app')

@section('title', $incomeSource->name)
@section('page-title', $incomeSource->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <a href="{{ route('income-sources.index') }}" class="text-decoration-none text-secondary small"><i class="bi bi-arrow-left"></i> Back to sources</a>
        <h1 class="h3 fw-bold mt-1 mb-0">{{ $incomeSource->name }}</h1>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('income-sources.edit', $incomeSource) }}" class="btn btn-warning btn-icon">
            <i class="bi bi-pencil"></i> Edit
        </a>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card stat-card text-bg-primary h-100">
            <div class="card-body">
                <h5 class="card-title">Invested Money</h5>
                <p class="card-text display-6">{{ number_format($incomeSource->investment_amount, 2) }}</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card {{ $incomeSource->is_active ? 'text-bg-success' : 'text-bg-secondary' }} h-100">
            <div class="card-body">
                <h5 class="card-title">Status</h5>
                <p class="card-text display-6">{{ $incomeSource->is_active ? 'Active' : 'Inactive' }}</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card text-bg-info h-100">
            <div class="card-body">
                <h5 class="card-title">Total Profit</h5>
                <p class="card-text display-6">{{ number_format($incomeSource->profits_total_amount_sum ?? 0, 2) }}</p>
                <p class="card-text small">Sum of "Total Profit" of all profits</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card text-bg-warning h-100">
            <div class="card-body">
                <h5 class="card-title">Profit Amount</h5>
                <p class="card-text display-6">{{ number_format($incomeSource->profits_amount_sum ?? 0, 2) }}</p>
                <p class="card-text small">Sum of "Profit Amount" of all profits</p>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-transparent pt-4 pb-0 border-bottom-0">
        <h5 class="card-title fw-bold mb-0">Recent Profits</h5>
        <p class="text-secondary small">Profit history for this source</p>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th class="text-end">Amount</th>
                        <th class="text-end">Total Amount</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($incomeSource->profits as $profit)
                        <tr>
                            <td>{{ $profit->date->format('M d, Y') }}</td>
                            <td class="text-end font-monospace">{{ number_format($profit->amount, 2) }}</td>
                            <td class="text-end font-monospace">{{ number_format($profit->total_amount, 2) }}</td>
                            <td class="text-secondary">{{ $profit->notes ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-5 text-secondary">
                                <i class="bi bi-graph-up-arrow fs-2 d-block mb-2"></i>
                                No profits recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@php
    $allocatedShare = (float) $incomeSource->investors->sum('pivot.profit_share_percentage');
    $investorTotal = (float) $incomeSource->investors->sum('pivot.invested_amount');
    $fieldLabels = [
        'name' => 'Name',
        'description' => 'Description',
        'investment_amount' => 'Invested money',
        'crowdfunding_amount' => 'Crowdfunding',
        'is_active' => 'Active',
        'invested_amount' => 'Invested',
        'profit_share_percentage' => 'Profit share %',
    ];
    $actionLabels = [
        'updated' => ['Updated', 'bg-primary-subtle text-primary-emphasis'],
        'investor_added' => ['Investor added', 'bg-success-subtle text-success-emphasis'],
        'investor_updated' => ['Investor changed', 'bg-warning-subtle text-warning-emphasis'],
        'investor_removed' => ['Investor removed', 'bg-danger-subtle text-danger-emphasis'],
    ];
    $fmt = function ($value) {
        if ($value === null || $value === '') return '—';
        if (is_bool($value)) return $value ? 'Yes' : 'No';
        return \Illuminate\Support\Str::limit((string) $value, 60);
    };
@endphp

<div class="card mt-4">
    <div class="card-header bg-transparent pt-4 pb-0 border-bottom-0 d-flex justify-content-between align-items-start flex-wrap gap-2">
        <div>
            <h5 class="card-title fw-bold mb-0">Investors</h5>
            <p class="text-secondary small mb-0">
                {{ number_format($investorTotal, 2) }} invested ·
                {{ number_format($allocatedShare, 2) }}% of profit allocated
                ({{ number_format(max(0, 100 - $allocatedShare), 2) }}% left)
            </p>
        </div>
    </div>
    <div class="card-body">
        @if($availableInvestors->isNotEmpty())
            <form method="POST" action="{{ route('income-sources.investors.store', $incomeSource) }}" class="row g-2 align-items-end mb-3">
                @csrf
                <div class="col-md-4">
                    <label for="investor_id" class="form-label small fw-medium">Investor</label>
                    <select class="form-select" id="investor_id" name="investor_id" required>
                        <option value="">Select investor…</option>
                        @foreach($availableInvestors as $inv)
                            <option value="{{ $inv->id }}" {{ old('investor_id') == $inv->id ? 'selected' : '' }}>{{ $inv->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="invested_amount" class="form-label small fw-medium">Invested Amount</label>
                    <input type="number" step="0.01" min="0" class="form-control" id="invested_amount" name="invested_amount" value="{{ old('invested_amount') }}" placeholder="0.00" required>
                </div>
                <div class="col-md-3">
                    <label for="profit_share_percentage" class="form-label small fw-medium">Profit Share %</label>
                    <input type="number" step="0.01" min="0" max="100" class="form-control" id="profit_share_percentage" name="profit_share_percentage" value="{{ old('profit_share_percentage') }}" placeholder="0.00" required>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-icon w-100"><i class="bi bi-plus-lg"></i> Add</button>
                </div>
            </form>
        @else
            <p class="small text-secondary mb-3">
                No more active investors to add. <a href="{{ route('investors.create') }}">Create an investor</a>.
            </p>
        @endif

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Investor</th>
                        <th class="text-end">Invested</th>
                        <th class="text-end">Profit Share %</th>
                        <th>Last Changed</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($incomeSource->investors as $inv)
                        <tr>
                            <td><a href="{{ route('investors.show', $inv) }}" class="fw-medium text-decoration-none">{{ $inv->name }}</a></td>
                            <td colspan="2">
                                <form id="pivot-{{ $inv->id }}" method="POST" action="{{ route('income-sources.investors.update', [$incomeSource, $inv]) }}" class="d-flex gap-2 justify-content-end">
                                    @csrf
                                    @method('PUT')
                                    <input type="number" step="0.01" min="0" name="invested_amount" value="{{ $inv->pivot->invested_amount }}" class="form-control form-control-sm text-end font-monospace" style="max-width: 9rem" aria-label="Invested amount">
                                    <input type="number" step="0.01" min="0" max="100" name="profit_share_percentage" value="{{ $inv->pivot->profit_share_percentage }}" class="form-control form-control-sm text-end font-monospace" style="max-width: 7rem" aria-label="Profit share percentage">
                                </form>
                            </td>
                            <td class="text-secondary small">{{ $inv->pivot->updated_at?->format('M d, Y H:i') }}</td>
                            <td class="text-end text-nowrap">
                                <button type="submit" form="pivot-{{ $inv->id }}" class="btn btn-sm btn-outline-success" title="Save"><i class="bi bi-check-lg"></i></button>
                                <form action="{{ route('income-sources.investors.destroy', [$incomeSource, $inv]) }}" method="POST" class="d-inline" onsubmit="return confirm('Remove {{ addslashes($inv->name) }} from this income source?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="Remove"><i class="bi bi-x-lg"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-secondary">No investors linked yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header bg-transparent pt-4 pb-0 border-bottom-0">
        <h5 class="card-title fw-bold mb-0">Update History</h5>
        <p class="text-secondary small">
            Last updated {{ $incomeSource->updated_at?->format('M d, Y H:i') ?? '—' }} · every change is recorded below
        </p>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 12rem">Updated At</th>
                        <th style="width: 10rem">Action</th>
                        <th>Changes</th>
                        <th style="width: 10rem">By</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($incomeSource->updateHistory as $entry)
                        @php [$label, $badge] = $actionLabels[$entry->action] ?? [ucfirst($entry->action), 'bg-secondary-subtle text-secondary-emphasis']; @endphp
                        <tr>
                            <td class="small font-monospace">{{ $entry->updated_at_value->format('Y-m-d H:i:s') }}</td>
                            <td><span class="badge rounded-pill {{ $badge }}">{{ $label }}</span></td>
                            <td class="small">
                                @if(isset($entry->changes['investor']))
                                    <span class="fw-medium">{{ $entry->changes['investor'] }}</span>:
                                @endif
                                @foreach(collect($entry->changes ?? [])->except('investor') as $field => $diff)
                                    <div>
                                        <span class="text-secondary">{{ $fieldLabels[$field] ?? $field }}:</span>
                                        <span class="text-decoration-line-through text-secondary">{{ $fmt($diff['old'] ?? null) }}</span>
                                        <i class="bi bi-arrow-right mx-1"></i>
                                        <span>{{ $fmt($diff['new'] ?? null) }}</span>
                                    </div>
                                @endforeach
                            </td>
                            <td class="small text-secondary">{{ $entry->user?->name ?? $entry->user?->email ?? 'System' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-secondary">No updates recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
