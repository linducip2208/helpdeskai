@extends('layouts.admin')
@section('title', __('Dashboard'))
@section('breadcrumbs', __('Support operations'))

@section('page-actions')
    <div class="dashboard-header-actions">
        <span class="dashboard-date">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15.5" rx="2.5"/><path d="M7.5 3.5v3M16.5 3.5v3M3.5 9.5h17M8 13h3M8 16h2"/></svg>
            <span>{{ now()->translatedFormat('l, d F Y') }}</span>
        </span>
        @can('reports.view')
            <a href="{{ route('admin.analytics.index') }}" class="btn dashboard-btn-secondary">{{ __('Analytics') }}</a>
        @endcan
        @can('tickets.create')
            <a href="{{ route('admin.tickets.create') }}" class="btn btn-primary dashboard-create-ticket">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                {{ __('New ticket') }}
            </a>
        @endcan
    </div>
@endsection

@section('content')
    @include('admin.dashboard.content')
@endsection
