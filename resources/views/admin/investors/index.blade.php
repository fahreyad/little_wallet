@extends('layouts.app')

@section('title', 'Investors')
@section('page-title', 'Investors')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 fw-bold mb-0">Investors</h1>
        <p class="text-secondary small mb-0">People who invest in your income sources</p>
    </div>
    <a href="{{ route('investors.create') }}" class="btn btn-primary btn-icon">
        <i class="bi bi-plus-lg"></i> Add Investor
    </a>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('investors.index') }}" class="row g-3 align-items-end">
            <div class="col-md-8">
                <label for="search" class="form-label fw-medium">Search</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control" id="search" name="search" value="{{ request('search') }}" placeholder="Name, email or phone">
                </div>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-icon"><i class="bi bi-funnel"></i> Filter</button>
                <a href="{{ route('investors.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Name</th>
                        <th>Contact</th>
                        <th class="text-end">Sources</th>
                        <th class="text-end">Total Invested</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($investors as $investor)
                        <tr>
                            <td class="fw-medium">{{ $investor->name }}</td>
                            <td class="text-secondary small">
                                {{ $investor->email ?: '' }}
                                @if($investor->email && $investor->phone)<br>@endif
                                {{ $investor->phone ?: '' }}
                                @if(!$investor->email && !$investor->phone) — @endif
                            </td>
                            <td class="text-end">{{ $investor->income_sources_count }}</td>
                            <td class="text-end font-monospace">{{ number_format($investor->total_invested ?? 0, 2) }}</td>
                            <td>
                                <span class="badge {{ $investor->is_active ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }} rounded-pill">
                                    {{ $investor->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('investors.show', $investor) }}" class="btn btn-sm btn-outline-info" title="View"><i class="bi bi-eye"></i></a>
                                <a href="{{ route('investors.edit', $investor) }}" class="btn btn-sm btn-outline-warning" title="Edit"><i class="bi bi-pencil"></i></a>
                                <form action="{{ route('investors.destroy', $investor) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this investor? Their links to income sources will also be removed.');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-secondary">
                                <i class="bi bi-person-badge fs-2 d-block mb-2"></i>
                                No investors yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($investors->hasPages())
        <div class="card-footer bg-transparent">{{ $investors->links() }}</div>
    @endif
</div>
@endsection
