@extends('layouts.admin')
@section('title', 'Bulk Email')
@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <a href="{{ route('admin.users.index') }}" class="btn btn-link px-0">&larr; Back to Users</a>
        <div class="card">
            <div class="card-header"><h3 class="card-title">Send Bulk Email</h3></div>
            <div class="card-body">
                <form action="{{ route('admin.users.bulk-email.send') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Recipients (roles)</label>
                        @foreach($roles ?? [] as $role)
                            <label class="form-check">
                                <input type="checkbox" name="roles[]" value="{{ $role }}" class="form-check-input" {{ in_array($role, old('roles', []), true) ? 'checked' : '' }}>
                                <span class="form-check-label">{{ ucfirst($role) }}</span>
                            </label>
                        @endforeach
                        <p class="text-muted small mb-0">Leave all unchecked to email every active user.</p>
                    </div>
                    <div class="mb-3">
                        <label class="form-check">
                            <input type="checkbox" name="active_only" value="1" checked class="form-check-input">
                            <span class="form-check-label">Active users only</span>
                        </label>
                    </div>
                    <div class="mb-3">
                        <label for="subject" class="form-label">Subject</label>
                        <input type="text" name="subject" id="subject" class="form-control" value="{{ old('subject') }}" maxlength="160" required>
                        @error('subject')<p class="text-danger small mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="body" class="form-label">Message</label>
                        <textarea name="body" id="body" rows="8" class="form-control" maxlength="10000" required>{{ old('body') }}</textarea>
                        @error('body')<p class="text-danger small mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div class="card-footer d-flex justify-content-end">
                        <a href="{{ route('admin.users.index') }}" class="btn me-2">Cancel</a>
                        <button type="submit" class="btn btn-primary" onclick="return confirm('Queue this email to the selected users?')">Queue Emails</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
