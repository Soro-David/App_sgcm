@extends('mairie.layouts.app')

@section('content')
<div class="row align-items-center mb-4">
    <div class="col">
        <h3 class="fw-bold mb-0">Historique des Rechargements</h3>
        <p class="text-muted small">Suivi complet des opérations de crédits par les agents</p>
    </div>
</div>

<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <h6 class="fw-bold mb-3 border-bottom pb-2"><i class="fas fa-filter text-primary me-2"></i> Filtres de recherche</h6>
                <form id="filter-form" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Agent</label>
                        <select id="agent_id" class="form-select border-0 bg-light rounded-3">
                            <option value="">Tous les agents</option>
                            @foreach($agents as $agent)
                                <option value="{{ $agent->id }}">{{ $agent->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Période du</label>
                        <input type="date" id="date_start" class="form-control border-0 bg-light rounded-3">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Au</label>
                        <input type="date" id="date_end" class="form-control border-0 bg-light rounded-3">
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn primary-btn w-100 rounded-3 fw-bold">
                            <i class="fas fa-search me-2"></i> Appliquer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-body p-0">
                <div class="table-responsive p-4">
                    <table id="rechargeHistoryTable" class="table table-hover align-middle" style="width:100%">
                        <thead class="bg-light text-muted small text-uppercase fw-bold">
                            <tr>
                                <th class="border-0 px-3">Date & Heure</th>
                                <th class="border-0 px-3">Référence</th>
                                <th class="border-0 px-3">Agent</th>
                                <th class="border-0 px-3">Contribuable</th>
                                <th class="border-0 px-3">N° Commerce</th>
                                <th class="border-0 px-3">Mode</th>
                                <th class="border-0 px-3 text-end">Montant</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            <!-- DataTables data here -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
    const RECHARGE_HISTORY_AJAX_URL = "{{ route('mairie.recharge.history.list') }}";
</script>
<script src="{{ asset('assets/js/mairie_recharge_history.js') }}"></script>
@endpush
