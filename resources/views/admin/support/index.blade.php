@extends('layouts.admin')

@section('title', __('Soporte'))

@section('content')
@php($reasons = \App\Models\SupportConversation::REASONS)
<div class="container pb-4">

    <div class="admin-page-title">
        <h1>{{ __('Soporte') }}</h1>
        <span class="text-muted small">{{ __('Conversaciones del asistente que pasaron a una persona') }}</span>
    </div>

    <div class="admin-card">
        <div class="admin-card-body">
            <form method="GET" action="{{ route('admin.support.index') }}" class="admin-filters">
                <select name="reason" class="form-control" aria-label="{{ __('Motivo') }}">
                    <option value="">{{ __('Cualquier motivo') }}</option>
                    @foreach($reasons as $reason)
                        <option value="{{ $reason }}" @selected(request('reason') === $reason)>{{ \App\Models\SupportConversation::reasonLabel($reason) }}</option>
                    @endforeach
                </select>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control" aria-label="{{ __('Desde') }}">
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control" aria-label="{{ __('Hasta') }}">
                <button type="submit" class="btn btn-primary btn-sm px-3">{{ __('Filtrar') }}</button>
                @if(request()->hasAny(['reason', 'date_from', 'date_to']))
                    <a href="{{ route('admin.support.index') }}" class="btn btn-light btn-sm">{{ __('Limpiar') }}</a>
                @endif
            </form>
        </div>
    </div>

    <div class="admin-card">
        <div class="table-responsive">
            <table class="table table-admin">
                <thead>
                    <tr>
                        <th>{{ __('Conversación') }}</th>
                        <th>{{ __('Escalada') }}</th>
                        <th>{{ __('Cliente') }}</th>
                        <th>{{ __('Motivo') }}</th>
                        <th>{{ __('Canal') }}</th>
                        <th>{{ __('Mensajes') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($conversations as $conversation)
                        <tr>
                            <td><a href="{{ route('admin.support.show', $conversation->id) }}" class="fw-600">#{{ $conversation->id }}</a></td>
                            <td class="text-nowrap">{{ $conversation->escalated_at?->format('d/m/Y H:i') }}</td>
                            <td>{{ $conversation->user?->name ?? '—' }}</td>
                            <td><span class="pill pill-muted">{{ \App\Models\SupportConversation::reasonLabel($conversation->escalation_reason) }}</span></td>
                            <td>{{ $conversation->channel === 'api' ? __('App') : __('Web') }}</td>
                            <td>{{ $conversation->messages_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">{{ __('No hay conversaciones escaladas con esos filtros.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $conversations->links() }}
</div>
@endsection
