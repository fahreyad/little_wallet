@extends('layouts.app')

@section('title', $investor->name)
@section('page-title', $investor->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <a href="{{ route('investors.index') }}" class="text-decoration-none text-secondary small"><i class="bi bi-arrow-left"></i> Back to investors</a>
        <h1 class="h3 fw-bold mt-1 mb-0">{{ $investor->name }}</h1>
        <p class="text-secondary small mb-0">
            {{ collect([$investor->email, $investor->phone])->filter()->implode(' · ') ?: 'No contact details' }}
        </p>
    </div>
    <a href="{{ route('investors.edit', $investor) }}" class="btn btn-warning btn-icon"><i class="bi bi-pencil"></i> Edit</a>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card stat-card text-bg-primary h-100">
            <div class="card-body">
                <h5 class="card-title">Total Invested</h5>
                <p class="card-text display-6">{{ number_format($investor->totalInvested(), 2) }}</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card text-bg-info h-100">
            <div class="card-body">
                <h5 class="card-title">Income Sources</h5>
                <p class="card-text display-6">{{ $investor->incomeSources->count() }}</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card {{ $investor->is_active ? 'text-bg-success' : 'text-bg-secondary' }} h-100">
            <div class="card-body">
                <h5 class="card-title">Status</h5>
                <p class="card-text display-6">{{ $investor->is_active ? 'Active' : 'Inactive' }}</p>
            </div>
        </div>
    </div>
</div>

@if($investor->notes)
    <div class="card mb-4"><div class="card-body">{{ $investor->notes }}</div></div>
@endif

<div class="card">
    <div class="card-header bg-transparent pt-4 pb-0 border-bottom-0">
        <h5 class="card-title fw-bold mb-0">Investments</h5>
        <p class="text-secondary small">Add or change investments from an income source's page.</p>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Income Source</th>
                        <th class="text-end">Invested</th>
                        <th class="text-end">Profit Share</th>
                        <th>Since</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($investor->incomeSources as $source)
                        <tr>
                            <td><a href="{{ route('income-sources.show', $source) }}" class="fw-medium text-decoration-none">{{ $source->name }}</a></td>
                            <td class="text-end font-monospace">{{ number_format($source->pivot->invested_amount, 2) }}</td>
                            <td class="text-end font-monospace">{{ number_format($source->pivot->profit_share_percentage, 2) }}%</td>
                            <td class="text-secondary small">{{ $source->pivot->created_at?->format('M d, Y') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-5 text-secondary">Not invested in any income source yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
