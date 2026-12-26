@extends('layouts.admin')
@section('title', __('Edit Role'))
@section('content')

<a href="{{ route('admin.roles.index') }}" class="btn btn-link px-0">&larr; {{ __('Back to Roles') }}</a>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">{{ __('Permissions for :role', ['role' => $role->name]) }}</h3>
    </div>
    <form action="{{ route('admin.roles.update', $role) }}" method="POST">
        @csrf @method('PUT')
        <div class="card-body">
            @forelse($permissions ?? [] as $group => $items)
                <div class="mb-4">
                    <h4 class="subheader mb-2">{{ ucfirst($group) }}</h4>
                    <div class="row g-2">
                        @foreach($items as $permission)
                            <div class="col-md-6">
                                <label class="form-check">
                                    <input type="checkbox" name="permissions[]" value="{{ $permission->name }}" class="form-check-input" {{ in_array($permission->name, old('permissions', $rolePermissions ?? []), true) ? 'checked' : '' }}>
                                    <span class="form-check-label"><code>{{ $permission->name }}</code></span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <p class="text-muted">{{ __('No permissions found. Run RolesAndPermissionsSeeder.') }}</p>
            @endforelse
        </div>
        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="{{ route('admin.roles.index') }}" class="btn">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-primary">{{ __('Save permissions') }}</button>
        </div>
    </form>
</div>

@endsection
