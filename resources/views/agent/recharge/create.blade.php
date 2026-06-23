@extends('agent.layouts.app')

@section('content')
<div class="row align-items-center mb-4">
    <div class="col-8">
        <h3 class="fw-bold mb-0">Rechargement de Compte</h3>
        <p class="text-muted small">Configurez le montant pour le compte : <strong>{{ $commercant->nom }}</strong></p>
    </div>
    <div class="col-4 text-end">
        <a href="{{ route('agent.recharge.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-2 border-0 bg-white shadow-sm">
            <i class="fas fa-times me-1"></i> Annuler
        </a>
    </div>
</div>

<div class="row">
    <!-- Infos Contribuable Card -->
    <div class="col-lg-5 mb-4">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                <span class="badge border text-orange border-orange rounded-pill small px-3 py-1 mb-2">Détails du compte</span>
                <h5 class="fw-bold mt-2 mb-0">{{ $commercant->nom }}</h5>
            </div>
            
            <div class="card-body p-4">
                <div class="d-flex align-items-center mb-4 pb-3 border-bottom">
                    <div class="rounded-circle overflow-hidden bg-light me-3 border flex-shrink-0" style="width: 70px; height: 70px;">
                        @if ($commercant->photo_profil && Storage::disk('public')->exists($commercant->photo_profil))
                            <img src="{{ asset('storage/' . $commercant->photo_profil) }}" class="w-100 h-100 object-fit-cover shadow-sm">
                        @else
                            <div class="w-100 h-100 d-flex align-items-center justify-content-center bg-light text-muted fw-bold fs-3">
                                {{ strtoupper(substr($commercant->nom, 0, 1)) }}
                            </div>
                        @endif
                    </div>
                    <div>
                        <p class="mb-0 fw-bold fs-5 text-dark">{{ number_format($solde->montant, 0, ',', ' ') }} <span class="small font-weight-normal text-muted">FCFA</span></p>
                        <p class="mb-0 text-muted small">Solde actuel disponible</p>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-6">
                        <label class="text-muted small text-uppercase fw-bold d-block mb-1">N° Commerce</label>
                        <span class="fw-semibold text-dark">{{ $commercant->num_commerce }}</span>
                    </div>
                    <div class="col-6 text-end">
                        <label class="text-muted small text-uppercase fw-bold d-block mb-1">Téléphone</label>
                        <span class="fw-semibold text-dark">{{ $commercant->telephone ?? 'Non renseigné' }}</span>
                    </div>
                    <div class="col-12 mt-3">
                        <label class="text-muted small text-uppercase fw-bold d-block mb-1">Adresse</label>
                        <span class="fw-semibold text-dark">{{ $commercant->adresse ?? 'Non renseigné' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Activation Recharge Card -->
    <div class="col-lg-7 mb-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-4 p-xl-5">
                <form action="{{ route('agent.recharge.store', $commercant->id) }}" method="POST">
                    @csrf
                    
                    <!-- Sélection Montant Prédéfini -->
                    <div class="mb-5">
                        <label class="form-label fw-bold small text-uppercase opacity-75 mb-3">Montants rapides (FCFA)</label>
                        <div class="row g-2">
                            @foreach([500, 1000, 2000, 5000, 10000, 20000] as $preset)
                                <div class="col-4 col-md-4">
                                    <input type="radio" class="btn-check" name="montant_radio" id="m_{{ $preset }}" value="{{ $preset }}" autocomplete="off">
                                    <label class="btn btn-outline-light border rounded-3 w-100 py-2 text-dark font-weight-bold transition-all preset-btn" for="m_{{ $preset }}">
                                        {{ number_format($preset, 0, ',', ' ') }}
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Input Montant Custom -->
                    <div class="mb-4">
                        <label for="montant" class="form-label fw-bold fs-6">Montant du rechargement</label>
                        <div class="input-group input-group-lg border rounded-3 overflow-hidden">
                            <span class="input-group-text bg-light border-0 ps-3">
                                <i class="fas fa-coins text-warning"></i>
                            </span>
                            <input type="number" 
                                   name="montant" 
                                   id="montant_input" 
                                   class="form-control border-0 ps-2" 
                                   placeholder="0.00" 
                                   min="100" 
                                   required>
                            <span class="input-group-text bg-white border-0 fw-bold text-muted pe-3">FCFA</span>
                        </div>
                        <div class="form-text mt-2 small text-muted">Minimum 100 FCFA par rechargement.</div>
                    </div>

                    <div class="mb-4">
                        <label for="mode_paiement" class="form-label fw-bold">Mode de paiement</label>
                        <select name="mode_paiement" id="mode_paiement" class="form-select form-select-lg border rounded-3" required>
                            <option value="Espèces" selected>Espèces (Cash)</option>
                            <option value="Chèque">Chèque</option>
                            <option value="Virement">Virement bancaire</option>
                            <option value="Mobile Money">Mobile Money (Reçu)</option>
                        </select>
                    </div>

                    <div id="confirm-box" class="alert alert-warning border-0 bg-light-orange p-3 rounded-3 mb-4 mt-2 d-none">
                        <div class="d-flex">
                            <i class="fas fa-exclamation-triangle mt-1 me-3 text-orange fs-5"></i>
                            <div>
                                <p class="mb-0 fw-bold text-dark small">Confirmation d'opération</p>
                                <p class="mb-0 small text-muted">Veuillez vérifier le montant avant de valider. Cette action est irréversible.</p>
                            </div>
                        </div>
                    </div>

                    <div class="d-grid mt-5">
                        <button type="submit" class="btn btn-primar py-3 rounded-3 fw-bold text-white shadow-sm transition-all hover-translate-y d-flex justify-content-center align-items-center">
                            <i class="fas fa-check-double me-2"></i> Valider le rechargement
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('css')
    <link rel="stylesheet" href="{{ asset('assets/css/recharge_custom.css') }}">
@endpush

@push('js')
    <script src="{{ asset('assets/js/agent_recharge_create.js') }}"></script>
@endpush
