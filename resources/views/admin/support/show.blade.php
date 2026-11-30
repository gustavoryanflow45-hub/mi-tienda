@extends('layouts.admin')

@section('title', __('Conversación #:id', ['id' => $conversation->id]))

@section('content')
<div class="container pb-4">

    <div class="admin-page-title">
        <h1>
            <a href="{{ route('admin.support.index') }}" class="text-muted mr-1" title="{{ __('Volver') }}"><i class="las la-arrow-left"></i></a>
            {{ __('Conversación #:id', ['id' => $conversation->id]) }}
        </h1>
        <div class="d-flex flex-wrap align-items-center" style="gap:.4rem;">
            <span class="pill pill-muted">{{ \App\Models\SupportConversation::reasonLabel($conversation->escalation_reason) }}</span>
            @if($conversation->isResolved())
                <span class="pill pill-ok">{{ __('Resuelto') }}</span>
            @else
                <span class="pill pill-muted">{{ __('Pendiente') }}</span>
                @can('support.resolve')
                    <form method="POST" action="{{ route('admin.support.resolve', $conversation->id) }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-primary"><i class="las la-check"></i> {{ __('Marcar como resuelto') }}</button>
                    </form>
                @else
                    <span class="text-muted small">{{ __('Solo lectura') }}</span>
                @endcan
            @endif
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="admin-card">
                <div class="admin-card-body">
                    <h2>{{ __('Mensajes') }}</h2>
                    {{-- Texto del cliente y del asistente tal cual, escapado: es dato, no HTML. --}}
                    @foreach($conversation->messages as $message)
                        <div class="mb-3">
                            <div class="small text-muted">
                                {{ $message->role === 'user' ? __('Cliente') : __('Asistente') }}
                                · {{ $message->created_at?->format('d/m/Y H:i') }}
                            </div>
                            <div class="p-2 rounded {{ $message->role === 'user' ? 'bg-light' : 'border' }}" style="white-space: pre-wrap; word-wrap: break-word;">{{ $message->content }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="admin-card">
                <div class="admin-card-body">
                    <h2>{{ __('Caso') }}</h2>
                    <dl class="mb-0">
                        <dt>{{ __('Escalada') }}</dt>
                        <dd>{{ $conversation->escalated_at?->format('d/m/Y H:i') }}</dd>
                        <dt>{{ __('Canal') }}</dt>
                        <dd>{{ $conversation->channel === 'api' ? __('App') : __('Web') }}</dd>
                        <dt>{{ __('Resumen del asistente') }}</dt>
                        <dd style="white-space: pre-wrap;">{{ $conversation->escalation_summary ?: '—' }}</dd>
                        @if($conversation->isResolved())
                            <dt>{{ __('Resuelto') }}</dt>
                            <dd>{{ $conversation->resolved_at?->format('d/m/Y H:i') }} · {{ $conversation->resolver?->name ?? __('Cuenta eliminada') }}</dd>
                        @endif
                    </dl>
                </div>
            </div>

            <div class="admin-card">
                <div class="admin-card-body">
                    <h2>{{ __('Cliente') }}</h2>
                    <dl class="mb-0">
                        <dt>{{ __('Nombre') }}</dt>
                        <dd>{{ $conversation->user?->name ?? '—' }}</dd>
                        <dt>{{ __('Correo de la cuenta') }}</dt>
                        <dd>{{ $conversation->user?->email ?? '—' }}</dd>
                    </dl>
                    <p class="small text-muted mt-2 mb-0">{{ __('Responde al cliente desde soporte@gustore.com, al correo de su cuenta. El asistente ya no responde en esta conversación.') }}</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
