@php
    $investor = $investor ?? null;
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label for="name" class="form-label fw-medium">Name</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-person"></i></span>
            <input type="text" class="form-control" id="name" name="name" value="{{ old('name', $investor?->name) }}" placeholder="Investor name" required>
        </div>
    </div>
    <div class="col-md-6">
        <label for="email" class="form-label fw-medium">Email</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input type="email" class="form-control" id="email" name="email" value="{{ old('email', $investor?->email) }}" placeholder="optional">
        </div>
    </div>
    <div class="col-md-6">
        <label for="phone" class="form-label fw-medium">Phone</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-telephone"></i></span>
            <input type="text" class="form-control" id="phone" name="phone" value="{{ old('phone', $investor?->phone) }}" placeholder="optional">
        </div>
    </div>
    <div class="col-12">
        <label for="notes" class="form-label fw-medium">Notes</label>
        <textarea class="form-control" id="notes" name="notes" rows="3">{{ old('notes', $investor?->notes) }}</textarea>
    </div>
    <div class="col-12">
        <div class="form-check form-switch">
            <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1" {{ old('is_active', $investor?->is_active ?? true) ? 'checked' : '' }}>
            <label class="form-check-label fw-medium" for="is_active">Active</label>
        </div>
    </div>
</div>
