@extends('layout')

@section('content')
@php
    $user = auth()->user();
    $initials = collect(preg_split('/\s+/', trim($user->name)))
        ->filter()
        ->take(2)
        ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
        ->implode('');
    $tabs = [
        'pendente' => ['label' => 'Pendentes', 'icon' => 'fa-clock', 'count' => $countPendentes],
        'resolvido' => ['label' => 'Resolvidos', 'icon' => 'fa-check-circle', 'count' => $countResolvidos],
        'todos' => ['label' => 'Todos', 'icon' => 'fa-layer-group', 'count' => $countTotal],
    ];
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
                <div class="ma-hero-avatar">{{ $initials }}</div>
                <div class="min-w-0">
                    <div class="ma-eyebrow">Meus alertas</div>
                    <h1 class="ma-title mb-1">Olá, {{ \Illuminate\Support\Str::of($user->name)->explode(' ')->first() }}</h1>
                    <div class="ma-subtitle">
                        @if($countPendentes > 0)
                            Você tem <strong>{{ $countPendentes }}</strong> {{ $countPendentes === 1 ? 'incidente pendente' : 'incidentes pendentes' }} sob sua responsabilidade.
                        @else
                            Nenhum incidente pendente com você. Bom trabalho!
                        @endif
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('home') }}" class="btn btn-sm ma-btn-ghost"><i class="fas fa-tv me-1"></i> Painel</a>
                @can('admin')
                    <a href="{{ route('dashboard') }}" class="btn btn-sm ma-btn-ghost"><i class="fas fa-chart-line me-1"></i> Dashboard</a>
                @endcan
            </div>
        </div>

        <div class="ma-hero-stats">
            <div class="ma-hero-stat">
                <span class="ma-hero-stat-value text-warning-soft">{{ $countPendentes }}</span>
                <span class="ma-hero-stat-label">Pendentes</span>
            </div>
            <div class="ma-hero-stat">
                <span class="ma-hero-stat-value text-success-soft">{{ $countResolvidos }}</span>
                <span class="ma-hero-stat-label">Resolvidos</span>
            </div>
            <div class="ma-hero-stat">
                <span class="ma-hero-stat-value">{{ $countTotal }}</span>
                <span class="ma-hero-stat-label">Total atribuído</span>
            </div>
        </div>
    </section>

    <!-- Filtros e busca -->
    <section class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <nav class="ma-tabs" aria-label="Filtrar por status">
            @foreach($tabs as $key => $tab)
                <a href="{{ route('alerts.my', array_filter(['status' => $key, 'search' => request('search')])) }}"
                   class="ma-tab {{ $statusFilter === $key ? 'active' : '' }}">
                    <i class="fas {{ $tab['icon'] }} me-1"></i> {{ $tab['label'] }}
                    <span class="ma-tab-count">{{ $tab['count'] }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('alerts.my') }}" class="ma-search">
            <input type="hidden" name="status" value="{{ $statusFilter }}">
            <i class="fas fa-search ma-search-icon"></i>
            <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm"
                   placeholder="Buscar serviço, ID externo, mensagem…" aria-label="Buscar">
            @if(request('search'))
                <a href="{{ route('alerts.my', ['status' => $statusFilter]) }}" class="ma-search-clear" title="Limpar busca"><i class="fas fa-times"></i></a>
            @endif
        </form>
    </section>

    @if(request('search'))
        <div class="small text-muted mb-3">
            {{ $alerts->total() }} {{ $alerts->total() === 1 ? 'resultado' : 'resultados' }} para <strong>“{{ request('search') }}”</strong>
        </div>
    @endif

    <!-- Lista -->
    <section class="row g-3">
        @forelse($alerts as $alert)
            @php
                $pendente = $alert->status_resolucao === 'pendente';
                $idadeMin = $alert->data_ocorrencia ? (int) $alert->data_ocorrencia->diffInMinutes(now()) : 0;
                if (!$pendente) {
                    $sev = ['cls' => 'is-done', 'label' => 'Resolvido', 'icon' => 'fa-check'];
                } elseif ($idadeMin >= 24 * 60) {
                    $sev = ['cls' => 'is-crit', 'label' => 'Crítico', 'icon' => 'fa-fire'];
                } elseif ($idadeMin >= 60) {
                    $sev = ['cls' => 'is-warn', 'label' => 'Atenção', 'icon' => 'fa-exclamation'];
                } else {
                    $sev = ['cls' => 'is-new', 'label' => 'Recente', 'icon' => 'fa-bolt'];
                }
                $repeticoes = (int) $alert->children_count;
                $ultima = $alert->children_max_data_ocorrencia ? \Carbon\Carbon::parse($alert->children_max_data_ocorrencia) : null;
            @endphp
            <div class="col-12 col-xl-6">
                <article class="ma-card {{ $sev['cls'] }}">
                    <header class="d-flex justify-content-between align-items-start gap-2">
                        <div class="min-w-0">
                            <a href="{{ route('alerts.show', $alert) }}" class="ma-card-title">{{ $alert->service_name ?? $alert->type }}</a>
                            <div class="d-flex flex-wrap gap-1 mt-1">
                                @if($alert->type && $alert->type !== $alert->service_name)
                                    <span class="ma-chip">{{ $alert->type }}</span>
                                @endif
                                <span class="ma-chip ma-chip-muted">#{{ $alert->id }}</span>
                                @if($alert->id_externo)
                                    <span class="ma-chip ma-chip-muted text-truncate" style="max-width: 220px;" title="ID externo">
                                        <i class="fas fa-fingerprint me-1"></i>{{ $alert->id_externo }}
                                    </span>
                                @endif
                            </div>
                        </div>
                        <span class="ma-pill flex-shrink-0"><i class="fas {{ $sev['icon'] }} me-1"></i>{{ $sev['label'] }}</span>
                    </header>

                    <div class="ma-meta">
                        <span title="{{ $alert->data_ocorrencia?->format('d/m/Y H:i:s') }}">
                            <i class="far fa-clock me-1"></i>{{ $alert->data_ocorrencia?->diffForHumans() }}
                        </span>
                        <span><i class="far fa-calendar me-1"></i>{{ $alert->data_ocorrencia?->format('d/m/Y H:i') }}</span>
                        @if($repeticoes > 0)
                            <span class="ma-repeat" title="Última ocorrência {{ $ultima?->format('d/m/Y H:i') }}">
                                <i class="fas fa-redo-alt me-1"></i>{{ $repeticoes + 1 }} ocorrências
                                @if($ultima) · última {{ $ultima->diffForHumans() }} @endif
                            </span>
                        @endif
                    </div>

                    <div class="ma-log">{{ \Illuminate\Support\Str::limit($alert->mensagem, 400) }}</div>

                    @if(!$pendente)
                        <div class="ma-resolution">
                            <div class="d-flex justify-content-between flex-wrap gap-1 mb-1">
                                <span class="fw-semibold"><i class="fas fa-check-double me-1"></i> Resolvido por {{ $alert->resolvidoPor?->name ?? 'responsável' }}</span>
                                <span class="small">
                                    {{ $alert->dataResolucao()?->format('d/m/Y H:i') }}
                                    @if($tempo = $alert->tempoResolucaoFormatado())
                                        · em {{ $tempo }}
                                    @endif
                                </span>
                            </div>
                            @if($alert->comentario)
                                <div class="ma-resolution-text">{{ $alert->comentario }}</div>
                            @endif
                        </div>
                    @endif

                    <footer class="ma-card-footer">
                        <a href="{{ route('alerts.show', $alert) }}" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-eye me-1"></i> Ver
                        </a>
                        @if($pendente)
                            <button type="button" class="btn btn-sm btn-success"
                                    onclick="openResolveModal({{ Js::from((string) $alert->id) }}, {{ Js::from($alert->service_name ?? $alert->type) }}, {{ Js::from((string) $alert->id_externo) }})">
                                <i class="fas fa-check me-1"></i> Resolver
                            </button>
                        @else
                            @can('admin')
                                <form method="POST" action="{{ route('alerts.reopen', $alert) }}" class="d-inline" onsubmit="return confirm('Deseja reabrir este alerta?');">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-warning">
                                        <i class="fas fa-undo me-1"></i> Reabrir
                                    </button>
                                </form>
                            @endcan
                        @endif
                    </footer>
                </article>
            </div>
        @empty
            <div class="col-12">
                <div class="ma-empty">
                    <div class="ma-empty-icon"><i class="fas {{ request('search') ? 'fa-search' : 'fa-clipboard-check' }}"></i></div>
                    <h3 class="h5 fw-bold mb-1">
                        @if(request('search'))
                            Nada encontrado
                        @elseif($statusFilter === 'pendente')
                            Tudo em dia!
                        @else
                            Nenhum alerta por aqui
                        @endif
                    </h3>
                    <p class="text-muted mb-0">
                        @if(request('search'))
                            Nenhum alerta corresponde à busca “{{ request('search') }}”.
                        @elseif($statusFilter === 'pendente')
                            Você não possui nenhum alerta pendente atribuído no momento.
                        @elseif($statusFilter === 'resolvido')
                            Nenhum alerta resolvido atribuído a você ainda.
                        @else
                            Você não possui nenhum alerta atribuído.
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

@include('partials.resolve-modal')

@include('partials.alert-cards-style')
@endsection
