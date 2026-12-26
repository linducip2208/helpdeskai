@extends('layouts.admin')
@section('title', __('Roles'))
@section('content')

<div class="row">
    <div class="col-12 col-lg-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ __('Roles') }}</h3>
                <div class="card-actions text-muted small">{{ __(':count permissions available', ['count' => $permissionCount ?? 0]) }}</div>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr>
                            <th>{{ __('Role') }}</th>
                            <th>{{ __('Users') }}</th>
                            <th>{{ __('Permissions') }}</th>
                            <th class="text-end">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($roles ?? [] as $role)
                            <tr>
                                <td><strong>{{ $role->name }}</strong></td>
                                <td class="text-muted">{{ $role->users_count }}</td>
                                <td class="text-muted">{{ $role->permissions_count }}</td>
                                <td class="text-end">
                                    <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-sm">{{ __('Edit permissions') }}</a>
                                    <form action="{{ route('admin.roles.destroy', $role) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this role?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger">{{ __('Delete') }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><div class="empty"><p class="empty-title">{{ __('No roles yet.') }}</p></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ __('Add Role') }}</h3></div>
            <div class="card-body">
                <form action="{{ route('admin.roles.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="role-name">{{ __('Role name') }}</label>
                        <input type="text" name="name" id="role-name" class="form-control" value="{{ old('name') }}" placeholder="supervisor" required pattern="[a-z0-9_-]+">
                        <div class="form-hint">Lowercase letters, numbers, underscore or dash only.</div>
                        @error('name')<p class="text-danger small mt-1">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="btn btn-primary w-100">{{ __('Create Role') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection
