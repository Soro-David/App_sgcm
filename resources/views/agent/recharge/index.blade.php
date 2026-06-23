@extends('agent.layouts.app')

@section('content')
<div class="row align-items-center mb-4">
    <div class="col-6">
        <h3 class="fw-bold mb-0">Rechargement de Compte</h3>
        <p class="text-muted small">Identifiez le contribuable pour créditer son compte</p>
    </div>
    <div class="col-6 text-end">
        <div class="p-2 border rounded d-inline-block bg-white shadow-sm">
            <i class="fas fa-wallet text-orange fs-4"></i>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-10 mx-auto">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-header bg-white border-bottom p-0">
                <nav class="nav nav-tabs nav-fill" id="rechargeTab" role="tablist">
                    <button class="nav-link py-3 border-0 active fw-semibold" id="qr-tab" data-bs-toggle="tab" data-bs-target="#qr" type="button" role="tab">
                        <i class="fas fa-qrcode me-2"></i> Scanner QR Code
                    </button>
                    <button class="nav-link py-3 border-0 fw-semibold" id="manual-tab" data-bs-toggle="tab" data-bs-target="#manual" type="button" role="tab">
                        <i class="fas fa-keyboard me-2"></i> Saisie Manuelle
                    </button>
                </nav>
            </div>
            
            <div class="card-body p-4">
                <div class="tab-content" id="rechargeTabContent">
                    <!-- QR Scan Pane -->
                    <div class="tab-pane fade show active" id="qr" role="tabpanel">
                        <div class="text-center">
                            <div class="qr-scanner-container border-dashed rounded-4 p-3 mb-4 bg-light">
                                <div id="reader" style="width: 100%; max-width: 380px; margin: 0 auto; overflow: hidden; border-radius: 12px;"></div>
                            </div>
                            <div class="alert alert-info border-0 bg-light-blue py-3 px-4 rounded-4 small">
                                <i class="fas fa-info-circle me-2 text-primary"></i> 
                                Visez le QR code du contribuable pour une identification instantanée.
                            </div>
                        </div>
                    </div>

                    <!-- Manual Input Pane -->
                    <div class="tab-pane fade" id="manual" role="tabpanel">
                        <form action="{{ route('agent.recharge.search') }}" method="POST">
                            @csrf
                            <div class="mb-4 mt-2">
                                <label for="num_commerce" class="form-label fw-bold small text-uppercase letter-spacing-1">Numéro de Commerce</label>
                                <div class="input-group input-group-lg border rounded-3 overflow-hidden">
                                    <span class="input-group-text bg-white border-0 ps-3">
                                        <i class="fas fa-search text-muted"></i>
                                    </span>
                                    <input type="text" 
                                           name="num_commerce" 
                                           id="num_commerce" 
                                           class="form-control border-0 ps-2" 
                                           placeholder="Ex: COMM-0001" 
                                           required>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primar w-100 py-3 rounded-3 fw-bold text-white shadow-sm transition-all hover-translate-y">
                                <i class="fas fa-check-circle me-2"></i> Rechercher le contribuable
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="text-center mt-4">
            <a href="{{ route('agent.dashboard') }}" class="text-muted text-decoration-none small">
                <i class="fas fa-arrow-left me-1"></i> Retour au tableau de bord
            </a>
        </div>
    </div>
</div>

<form id="qr-search-form" action="{{ route('agent.recharge.search') }}" method="POST" style="display: none;">
    @csrf
    <input type="hidden" name="num_commerce" id="qr-num-commerce">
</form>
@endsection

@push('css')
    <link rel="stylesheet" href="{{ asset('assets/css/recharge_custom.css') }}">
@endpush

@push('js')
    <script src="https://unpkg.com/html5-qrcode"></script>
    <script src="{{ asset('assets/js/agent_recharge_index.js') }}"></script>
@endpush
