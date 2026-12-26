@extends('layouts.admin')
@section('title', __('Customers'))
@section('content')

<div class="card mb-3">
    <div class="card-body">
        <form action="{{ route('admin.customers.index') }}" method="GET">
            <div class="row g-2">
                <div class="col-md-8">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('Search name or email...') }}" class="form-control">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100">{{ __('Search') }}</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>{{ __('Customer') }}</th>
                    <th>{{ __('Email') }}</th>
                    <th>{{ __('Tickets') }}</th>
                    <th>{{ __('Open') }}</th>
                    <th>{{ __('Joined') }}</th>
                    <th class="text-end">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers ?? [] as $customer)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <span class="avatar avatar-sm me-2">{{ strtoupper(substr($customer->name ?? 'U', 0, 1)) }}</span>
                                <strong>{{ $customer->name }}</strong>
                            </div>
                        </td>
                        <td class="text-muted">{{ $customer->email }}</td>
                        <td class="text-muted">{{ $customer->tickets_count }}</td>
                        <td class="text-muted">{{ $customer->open_tickets_count }}</td>
                        <td class="text-muted">{{ wib($customer->created_at, 'd F Y', false) }}</td>
                        <td class="text-end">
                            <a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-sm">{{ __('View 360') }}</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty">
                                <p class="empty-title">{{ __('No customers found') }}</p>
                                <p class="empty-subtitle text-muted">{{ __('Customers appear here after registration or ticket submission.') }}</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer d-flex align-items-center justify-content-center">
        {{ ($customers ?? collect())->links() }}
    </div>
</div>

@endsection
