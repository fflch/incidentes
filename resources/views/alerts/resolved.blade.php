@extends('layout')

@section('content')
@php
    // Mantém os filtros ao trocar de aba / limpar a busca
    $filtros = fn (array $extra = []) => array_filter(array_merge([
        'periodo' => $periodo,
        'resolvido_por' => $resolvidoPor,
        'search' => request('search'),
    ], $extra), fn ($v) => $v !== null && $v !== '');
@endphp

<div class="ma-wrap py-4">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    @endif

    <!-- Cabeçalho -->
    <section class="ma-hero mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <div class="ma-hero-avatar"><i class="fas fa-check-double"></i></div>
                <div class="min-w-0">
                    <div class="ma-eyebrow">Histórico</div>
                    <h1 class="ma-title mb-1">Alertas resolvidos</h1>
                    <div class="ma-subtitle">Incidentes finalizados, comentários de encerramento, tempo de resolução e responsáveis.</div>
                </div>
            </div>

            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('home') }}" class="btn btn-sm ma-btn-ghost"><i class="fas fa-tv me-1"></i> Painel</a>
                <a href="{{ route('dashboard') }}" class="btn btn-sm ma-btn-ghost"><i class="fas fa-chart-line me-1"></i> Dashboard</a>
            </div>
        </div>

        <div class="ma-hero-stats">
            <div class="ma-hero-stat">
                <span class="ma-hero-stat-value text-success-soft">{{ $countTotal }}</span>
                <span class="ma-hero-stat-label">Resolvidos</span>
            </div>
            <div class="ma-hero-stat">
                <span class="ma-hero-stat-value">{{ $count7d }}</span>
                <span class="ma-hero-stat-label">Últimos 7 dias</span>
            </div>
            <div class="ma-hero-stat">
                <span class="ma-hero-stat-value">{{ $countMeus }}</span>
                <span class="ma-hero-stat-label">Resolvidos por você</span>
            </div>
        </div>
    </section>

    <!-- Filtros e busca -->
    <section class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <nav class="ma-tabs" aria-label="Filtrar por período de resolução">
            @foreach($tabs as $key => $tab)
                <a href="{{ route('alerts.resolved', $filtros(['periodo' => $key === 'todos' ? null : $key])) }}"
                   class="ma-tab {{ $periodo === $key ? 'active' : '' }}">
                    {{ $tab['label'] }}
                    <span class="ma-tab-count">{{ $tab['count'] }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('alerts.resolved') }}" class="d-flex gap-2 flex-wrap align-items-center">
            @if($periodo !== 'todos')
                <input type="hidden" name="periodo" value="{{ $periodo }}">
            @endif
            <select name="resolvido_por" class="form-select form-select-sm ma-select" aria-label="Resolvido por" onchange="this.form.submit()">
                <option value="">Resolvido por: todos</option>
                @foreach($resolvedores as $u)
                    <option value="{{ $u->id }}" @selected($resolvidoPor === $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
            <div class="ma-search">
                <i class="fas fa-search ma-search-icon"></i>
                <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm"
                       placeholder="Buscar serviço, ID externo, mensagem, comentário…" aria-label="Buscar">
                @if(request('search'))
                    <a href="{{ route('alerts.resolved', $filtros(['search' => null])) }}" class="ma-search-clear" title="Limpar busca"><i class="fas fa-times"></i></a>
                @endif
            </div>
        </form>
    </section>

    @if(request('search') || $resolvidoPor)
        <div class="small text-muted mb-3">
            {{ $alerts->total() }} {{ $alerts->total() === 1 ? 'resultado' : 'resultados' }}
            @if(request('search')) para <strong>“{{ request('search') }}”</strong> @endif
            @if($resolvidoPor) resolvidos por <strong>{{ $resolvedores->firstWhere('id', $resolvidoPor)?->name ?? '—' }}</strong> @endif
            · <a href="{{ route('alerts.resolved', $periodo !== 'todos' ? ['periodo' => $periodo] : []) }}">limpar filtros</a>
        </div>
    @endif

    <!-- Lista -->
    <section class="row g-3">
        @forelse($alerts as $alert)
            @php
                $repeticoes = (int) $alert->children_count;
                $ultima = $alert->children_max_data_ocorrencia ? \Carbon\Carbon::parse($alert->children_max_data_ocorrencia) : null;
            @endphp
            <div class="col-12 col-xl-6">
                <article class="ma-card is-done">
                    <header class="d-flex justify-content-between align-items-start gap-2">
                        <div class="min-w-0">
                            <a href="{{ route('alerts.show', $alert) }}" class="ma-card-title">{{ $alert->service_name ?? $alert->type }}</a>
                            <div class="d-flex flex-wrap gap-1 mt-1">
                                @if($alert->type && $alert->type !== $alert->service_name)
                                    <span class="ma-chip">{{ $alert->type }}</span>
                                @endif
                                <span class="ma-chip ma-chip-muted">#{{ $alert->id }}</span>
                                @if($alert->id_externo)
                                    <span class="ma-chip ma-chip-muted text-truncate" style="max-width: 220px;" title="ID externo: {{ $alert->id_externo }}">
                                        <i class="fas fa-fingerprint me-1"></i>{{ $alert->id_externo }}
                                    </span>
                                @endif
                            </div>
                        </div>
                        <span class="ma-pill flex-shrink-0"><i class="fas fa-check me-1"></i>Resolvido</span>
                    </header>

                    <div class="ma-meta">
                        <span title="Ocorrência {{ $alert->data_ocorrencia?->format('d/m/Y H:i:s') }}">
                            <i class="far fa-calendar me-1"></i>{{ $alert->data_ocorrencia?->format('d/m/Y H:i') }}
                        </span>
                        <span title="Responsável">
                            <i class="fas fa-user me-1"></i>{{ $alert->atribuidoUser?->name ?? 'Não atribuído' }}
                        </span>
                        @if($repeticoes > 0)
                            <span class="ma-repeat" title="Última ocorrência {{ $ultima?->format('d/m/Y H:i') }}">
                                <i class="fas fa-redo-alt me-1"></i>{{ $repeticoes + 1 }} ocorrências
                                @if($ultima) · última {{ $ultima->diffForHumans() }} @endif
                            </span>
                        @endif
                    </div>

                    <div class="ma-log">{{ \Illuminate\Support\Str::limit($alert->mensagem, 400) }}</div>

                    <div class="ma-resolution">
                        <div class="d-flex justify-content-between flex-wrap gap-1 mb-1">
                            <span class="fw-semibold"><i class="fas fa-check-double me-1"></i> Resolvido por {{ $alert->resolvidoPor?->name ?? 'Sistema' }}</span>
                            <span class="small" title="{{ $alert->dataResolucao()?->format('d/m/Y H:i:s') }}">
                                {{ $alert->dataResolucao()?->format('d/m/Y H:i') }}
                                @if($tempo = $alert->tempoResolucaoFormatado())
                                    · em {{ $tempo }}
                                @endif
                            </span>
                        </div>
                        <div class="ma-resolution-text">{{ $alert->comentario ?: 'Nenhum comentário registrado no fechamento.' }}</div>
                    </div>

                    <footer class="ma-card-footer">
                        <a href="{{ route('alerts.show', $alert) }}" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-eye me-1"></i> Ver
                        </a>
                        <form method="POST" action="{{ route('alerts.reopen', $alert) }}" class="d-inline" onsubmit="return confirm('Deseja reabrir este alerta?');">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-warning">
                                <i class="fas fa-undo me-1"></i> Reabrir
                            </button>
                        </form>
                    </footer>
                </article>
            </div>
        @empty
            <div class="col-12">
                <div class="ma-empty">
                    <div class="ma-empty-icon"><i class="fas {{ request('search') ? 'fa-search' : 'fa-folder-open' }}"></i></div>
                    <h3 class="h5 fw-bold mb-1">Nenhum alerta resolvido encontrado</h3>
                    <p class="text-muted mb-0">
                        @if(request('search'))
                            Nenhum alerta resolvido corresponde à busca “{{ request('search') }}”.
                        @else
                            Não há incidentes resolvidos para os filtros escolhidos.
                        @endif
                    </p>
                </div>
            </div>
        @endforelse
    </section>

    @if($alerts->hasPages())
        <div class="mt-4 d-flex justify-content-center">
            {{ $alerts->links() }}
        </div>
    @endif
</div>

@include('partials.alert-cards-style')
<style>
    .ma-select { width: auto; max-width: 240px; height: 38px; border-radius: 10px; border-color: #d0d5dd; }
    @media (max-width: 575.98px) { .ma-select { max-width: 100%; width: 100%; } }
</style>
@endsection
