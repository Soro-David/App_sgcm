@extends('commercant.layouts.app')

@section('title', 'Sélection de l\'opérateur de paiement')

@push('css')
    <style>
        .provider-card {
            border-radius: 15px;
            overflow: hidden;
            transition: all 0.3s ease;
            cursor: pointer;
            border: 2px solid transparent;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 30px;
            text-align: center;
            background: white;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .provider-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        }

        .provider-card.selected {
            border-color: #28a745;
            background-color: #f8fff9;
        }

        .provider-logo {
            width: 80px;
            height: 80px;
            object-fit: contain;
            margin-bottom: 20px;
        }

        .provider-name {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .summary-card {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            border-left: 5px solid #28a745;
        }

        .btn-pay {
            padding: 15px 40px;
            font-size: 1.2rem;
            font-weight: 700;
            border-radius: 50px;
            transition: all 0.3s ease;
        }

        /* Provider Colors */
        .card-wave:hover { border-color: #00A3E0; }
        .card-mtn:hover { border-color: #FFCC00; }
        .card-orange:hover { border-color: #FF7900; }
        .card-moov:hover { border-color: #0066B2; }

        .wave-text { color: #00A3E0; }
        .mtn-text { color: #d4aa00; }
        .orange-text { color: #FF7900; }
        .moov-text { color: #0066B2; }
    </style>
@endpush

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="text-center mb-5">
                <h2 class="fw-bold">Mode de Paiement</h2>
                <p class="text-muted">Veuillez sélectionner votre opérateur pour finaliser la recharge de <strong>{{ number_format($montant, 0, ',', ' ') }} FCFA</strong></p>
            </div>

            <div class="summary-card mb-5">
                <div class="row align-items-center">
                    <div class="col-sm-8">
                        <h5 class="mb-1">Récapitulatif de la transaction</h5>
                        <p class="mb-0 text-muted">Recharge de compte commerçant</p>
                    </div>
                    <div class="col-sm-4 text-sm-end">
                        <h3 class="fw-bold text-success mb-0">{{ number_format($montant, 0, ',', ' ') }} FCFA</h3>
                    </div>
                </div>
            </div>

            <form action="{{ route('commercant.recharge.store') }}" method="POST" id="paymentForm">
                @csrf
                <input type="hidden" name="montant" value="{{ $montant }}">
                <input type="hidden" name="operateur" id="selected_operateur" value="">

                <div class="row g-4 mb-5">
                    <!-- Wave -->
                    <div class="col-6 col-md-3">
                        <div class="provider-card card-wave" onclick="selectOperateur('wave', this)">
                            <img src="{{ asset('assets/images/payments/wave.jpg') }}" onerror="this.src='https://play-lh.googleusercontent.com/6_S7S5K5l1X6-7v9v5f8H4-yF4YyZz8z9z9z9z9z9z9z9z9z9z9z9z9z9z9z9z9z9z9'; this.style.display='block';" alt="Wave" class="provider-logo">
                            <div class="provider-name wave-text">Wave</div>
                        </div>
                    </div>

                    <!-- Orange -->
                    <div class="col-6 col-md-3">
                        <div class="provider-card card-orange" onclick="selectOperateur('orange', this)">
                            <img src="{{ asset('assets/images/payments/orange.png') }}" onerror="this.src='https://upload.wikimedia.org/wikipedia/commons/thumb/c/c8/Orange_logo.svg/1024px-Orange_logo.svg.png'; this.style.display='block';" alt="Orange" class="provider-logo">
                            <div class="provider-name orange-text">Orange</div>
                        </div>
                    </div>

                    <!-- MTN -->
                    <div class="col-6 col-md-3">
                        <div class="provider-card card-mtn" onclick="selectOperateur('mtn', this)">
                            <img src="{{ asset('assets/images/payments/mtn.png') }}" onerror="this.src='https://upload.wikimedia.org/wikipedia/commons/thumb/a/af/MTN_Logo.svg/1024px-MTN_Logo.svg.png'; this.style.display='block';" alt="MTN" class="provider-logo">
                            <div class="provider-name mtn-text">MTN</div>
                        </div>
                    </div>

                    <!-- Moov -->
                    <div class="col-6 col-md-3">
                        <div class="provider-card card-moov" onclick="selectOperateur('moov', this)">
                            <img src="{{ asset('assets/images/payments/moov.png') }}" onerror="this.src='https://upload.wikimedia.org/wikipedia/fr/thumb/5/52/Moov_Africa_logo.svg/1200px-Moov_Africa_logo.svg.png'; this.style.display='block';" alt="Moov" class="provider-logo">
                            <div class="provider-name moov-text">Moov</div>
                        </div>
                    </div>
                </div>

                <div class="text-center">
                    <a href="{{ route('commercant.recharge.index') }}" class="btn btn-light px-5 me-3">Annuler</a>
                    <button type="submit" id="btn-submit" class="btn btn-success btn-pay px-5" disabled>
                        Payer {{ number_format($montant, 0, ',', ' ') }} FCFA
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('js')
    <script>
        function selectOperateur(id, element) {
            // Remove selected class from all cards
            document.querySelectorAll('.provider-card').forEach(card => {
                card.classList.remove('selected');
            });
            
            // Add selected class to clicked card
            element.classList.add('selected');
            
            // Set input value
            document.getElementById('selected_operateur').value = id;
            
            // Enable submit button
            document.getElementById('btn-submit').disabled = false;
        }
    </script>
@endpush
