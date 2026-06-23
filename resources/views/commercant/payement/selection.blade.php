@extends('commercant.layouts.app')

@section('title', 'Choix du mode de paiement')

@push('css')
    <style>
        .method-card {
            border-radius: 15px;
            overflow: hidden;
            transition: all 0.3s ease;
            cursor: pointer;
            border: 2px solid transparent;
            padding: 30px;
            text-align: center;
            background: white;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .method-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            border-color: #007bff;
        }

        .method-card.selected {
            border-color: #28a745;
            background-color: #f8fff9;
        }

        .method-icon {
            font-size: 3rem;
            margin-bottom: 15px;
            color: #007bff;
        }

        .provider-grid {
            display: none;
            margin-top: 30px;
        }

        .provider-logo {
            width: 70px;
            height: 70px;
            object-fit: contain;
            margin-bottom: 10px;
            border-radius: 12px;
        }

        .provider-item {
            cursor: pointer;
            padding: 15px;
            border-radius: 15px;
            border: 2px solid #eee;
            transition: all 0.2s;
            background: white;
            text-align: center;
        }

        .provider-item:hover {
            border-color: #007bff;
            background: #f0f7ff;
        }

        .provider-item.selected {
            border-color: #28a745;
            background: #f8fff9;
        }

        .summary-box {
            background: #fff;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
        }
    </style>
@endpush

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <h2 class="mb-4 fw-bold"><i class="fas fa-credit-card me-2"></i> Finaliser mon paiement</h2>

            <!-- Récapitulatif -->
            <div class="summary-box border-start border-primary border-5">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h5 class="text-primary mb-1">Taxe : {{ $taxe->nom }}</h5>
                        <p class="text-muted mb-0">Paiement pour {{ $nombre_periodes }} période(s)</p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <h3 class="fw-bold mb-0">{{ number_format($montant, 0, ',', ' ') }} FCFA</h3>
                    </div>
                </div>
            </div>

            <h5 class="mb-4">Choisissez votre méthode de paiement :</h5>

            <div class="row g-4">
                <!-- Option Compte -->
                <div class="col-md-6">
                    <div class="method-card" id="card-account" onclick="chooseMethod('account')">
                        <div class="method-icon"><i class="fas fa-wallet text-success"></i></div>
                        <h4 class="fw-bold">Par mon compte</h4>
                        <p class="text-muted small mb-1">Débiter votre solde actuel</p>
                        <div class="badge bg-light text-dark border p-2">
                            Solde disponible : <strong>{{ number_format($soldeDisponible, 0, ',', ' ') }} FCFA</strong>
                        </div>
                        @if($soldeDisponible < $montant)
                            <div class="text-danger mt-2 small"><i class="fas fa-exclamation-triangle"></i> Solde insuffisant</div>
                        @endif
                    </div>
                </div>

                <!-- Option Direct -->
                <div class="col-md-6">
                    <div class="method-card" id="card-direct" onclick="chooseMethod('direct')">
                        <div class="method-icon"><i class="fas fa-mobile-alt text-primary"></i></div>
                        <h4 class="fw-bold">Directement</h4>
                        <p class="text-muted small">Payer via Mobile Money (Wave, Orange, MTN, Moov)</p>
                    </div>
                </div>
            </div>

            <!-- Grille des opérateurs (cachée par défaut) -->
            <div id="provider-selection" class="provider-grid">
                <h5 class="mb-3 text-center">Sélectionnez votre opérateur mobile :</h5>
                <div class="row g-3 justify-content-center">
                    <div class="col-6 col-md-3">
                        <div class="provider-item" onclick="selectProvider('wave', this)">
                            <img src="{{ asset('assets/images/payments/wave.jpg') }}" onerror="this.src='https://api.wave.com/v1/checkout/sessions';" class="provider-logo">
                            <div class="fw-bold">Wave</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="provider-item" onclick="selectProvider('orange', this)">
                            <img src="{{ asset('assets/images/payments/orange.png') }}" onerror="this.src='https://upload.wikimedia.org/wikipedia/commons/thumb/c/c8/Orange_logo.svg/1024px-Orange_logo.svg.png';" class="provider-logo">
                            <div class="fw-bold">Orange</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="provider-item" onclick="selectProvider('mtn', this)">
                            <img src="{{ asset('assets/images/payments/mtn.png') }}" onerror="this.src='https://upload.wikimedia.org/wikipedia/commons/thumb/a/af/MTN_Logo.svg/1024px-MTN_Logo.svg.png';" class="provider-logo">
                            <div class="fw-bold">MTN</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="provider-item" onclick="selectProvider('moov', this)">
                            <img src="{{ asset('assets/images/payments/moov.png') }}" onerror="this.src='https://upload.wikimedia.org/wikipedia/fr/thumb/5/52/Moov_Africa_logo.svg/1200px-Moov_Africa_logo.svg.png';" class="provider-logo">
                            <div class="fw-bold">Moov</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Formulaires de soumission (cachés) -->
            <form id="form-account" action="{{ route('commercant.payement.effectuer') }}" method="POST" style="display: none;">
                @csrf
                <input type="hidden" name="taxe_id" value="{{ $taxe->id }}">
                <input type="hidden" name="nombre_periodes" value="{{ $nombre_periodes }}">
            </form>

            <form id="form-direct" action="{{ route('commercant.payement.direct') }}" method="POST" style="display: none;">
                @csrf
                <input type="hidden" name="taxe_id" value="{{ $taxe->id }}">
                <input type="hidden" name="nombre_periodes" value="{{ $nombre_periodes }}">
                <input type="hidden" name="operateur" id="input-operateur">
            </form>

            <div class="text-center mt-5">
                <a href="{{ route('commercant.payement.create') }}" class="btn btn-light px-5 me-3">Annuler</a>
                <button type="button" id="btn-confirm" class="btn btn-primary btn-lg px-5" disabled onclick="confirmPayment()">
                    Confirmer le paiement
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        let selectedMethod = null;
        let selectedProvider = null;

        function chooseMethod(method) {
            selectedMethod = method;
            
            // UI
            document.querySelectorAll('.method-card').forEach(c => c.classList.remove('selected'));
            document.getElementById(`card-${method}`).classList.add('selected');
            
            if (method === 'direct') {
                document.getElementById('provider-selection').style.display = 'block';
                document.getElementById('btn-confirm').disabled = (selectedProvider === null);
                document.getElementById('btn-confirm').innerText = 'Payer ' + '{{ number_format($montant, 0, ',', ' ') }}' + ' FCFA';
            } else {
                document.getElementById('provider-selection').style.display = 'none';
                const canPay = {{ $soldeDisponible >= $montant ? 'true' : 'false' }};
                document.getElementById('btn-confirm').disabled = !canPay;
                document.getElementById('btn-confirm').innerText = 'Payer via mon compte';
            }
        }

        function selectProvider(id, element) {
            selectedProvider = id;
            document.getElementById('input-operateur').value = id;
            
            // UI
            document.querySelectorAll('.provider-item').forEach(i => i.classList.remove('selected'));
            element.classList.add('selected');
            
            document.getElementById('btn-confirm').disabled = false;
        }

        function confirmPayment() {
            if (selectedMethod === 'account') {
                Swal.fire({
                    title: 'Confirmer le paiement',
                    text: "Voulez-vous vraiment débiter {{ number_format($montant, 0, ',', ' ') }} FCFA de votre compte ?",
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#28a745',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Oui, confirmer',
                    cancelButtonText: 'Annuler'
                }).then((result) => {
                    if (result.isConfirmed) {
                        submitAccountPayment();
                    }
                });
            } else if (selectedMethod === 'direct') {
                document.getElementById('form-direct').submit();
            }
        }

        function submitAccountPayment() {
            const form = $('#form-account');
            const btn = $('#btn-confirm');
            
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>En cours...');
            
            $.ajax({
                url: form.attr('action'),
                method: 'POST',
                data: form.serialize(),
                success: function(response) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Paiement réussi',
                        text: response.message,
                    }).then(() => {
                        window.location.href = "{{ route('commercant.payement.index') }}";
                    });
                },
                error: function(xhr) {
                    const msg = xhr.responseJSON ? xhr.responseJSON.message : "Erreur technique";
                    Swal.fire({
                        icon: 'error',
                        title: 'Échec du paiement',
                        text: msg
                    });
                    btn.prop('disabled', false).html('Confirmer le paiement');
                }
            });
        }
    </script>
@endpush
