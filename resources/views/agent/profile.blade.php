@extends('agent.layouts.app')

@section('title', 'Mon Compte - Agent de Recouvrement')

@section('content')
    <div class="container-fluid">
        <!-- Header Section -->
        <div class="row mb-4">
            <div class="col-12">
                <h3 class="font-weight-bold text-dark">Mon Compte</h3>
                <p class="text-muted">Consultez vos statistiques personnelles et vos versements.</p>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row">
            <div class="col-md-4 mb-4">
                <div class="card card-statistics shadow-sm border-0 h-100"
                    style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%); color: white; border-radius: 15px;">
                    <div class="card-body p-4 text-center">
                        <i class="fas fa-wallet mb-3 opacity-50" style="font-size: 1.5rem;"></i>
                        <p class="mb-1 opacity-75">Total Encaissé</p>
                        <h2 class="font-weight-bold mb-0">{{ number_format($totalEncaisse, 0, ',', ' ') }}
                            <small>FCFA</small></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card card-statistics shadow-sm border-0 h-100"
                    style="background: linear-gradient(135deg, #edd626 0%, #fc8712 100%); color: white; border-radius: 15px;">
                    <div class="card-body p-4 text-center">
                        <i class="fas fa-hand-holding-usd mb-3 opacity-50" style="font-size: 1.5rem;"></i>
                        <p class="mb-1 opacity-75">Montant Versé</p>
                        <h2 class="font-weight-bold mb-0">{{ number_format($totalVerse, 0, ',', ' ') }}
                            <small>FCFA</small></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card card-statistics shadow-sm border-0 h-100"
                    style="background: linear-gradient(135deg, #e34242 0%, #e34242 100%); color: white; border-radius: 15px;">
                    <div class="card-body p-4 text-center">
                        <i class="fas fa-exclamation-circle mb-3 opacity-50" style="font-size: 1.5rem;"></i>
                        <p class="mb-1 opacity-75">Dette (Reste à verser)</p>
                        <h2 class="font-weight-bold mb-0">
                            {{ number_format($detteActuelle, 0, ',', ' ') }} <small>FCFA</small></h2>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card shadow-sm border-0" style="border-radius: 25px;">
                    <div class="card-body p-4">
                        <h5 class="text-uppercase font-weight-bold mb-3" style="letter-spacing: 0.5px; color: #000; font-family: sans-serif;">ACTIONS RAPIDES</h5>
                        <hr class="mb-4" style="border-top: 1px solid #e0e0e0;">
                        <div class="row">
                            <div class="col-6 mb-3">
                                <a href="{{ route('agent.encaissement.index') }}" class="btn text-white w-100" 
                                   style="background-color: #ff7b0f; border-radius: 50px; font-weight: 600; display: flex; align-items: center; justify-content: center; border: none; font-size: 1.1rem; transition: all 0.3s; padding: 12px;">
                                    <i class="fas fa-credit-card mr-2 text-white  me-4"></i> Faire un encaissement
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="{{ route('agent.contribuable.index') }}" class="btn w-100" 
                                   style="background-color: transparent; color: #ff7b0f; border: 2px solid #ff7b0f; border-radius: 50px; font-weight: 600; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; transition: all 0.3s; padding: 10px;">
                                    <i class="fas fa-chart-line mr-2 me-4"></i> Tableau de bord
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Last 10 Versements -->
        <div class="row">
            <div class="col-12">
                <div class="card shadow-sm border-0" style="border-radius: 15px;">
                    <div class="card-header bg-white border-0 py-3">
                        <h5 class="mb-0 font-weight-bold"><i class="fas fa-history mr-2 text-info"></i> 10 Derniers
                            Versements</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th class="border-0">Date</th>
                                        <th class="border-0 text-right">Montant Perçu</th>
                                        <th class="border-0 text-right">Montant Versé</th>
                                        <th class="border-0 text-right">Reste</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($lastVersements as $versement)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <i class="fas fa-calendar-alt text-muted mr-2"></i>
                                                    {{ $versement->created_at->format('d/m/Y H:i') }}
                                                </div>
                                            </td>
                                            <td class="text-right">
                                                {{ number_format($versement->montant_percu, 0, ',', ' ') }} FCFA</td>
                                            <td class="text-right text-success font-weight-bold">
                                                {{ number_format($versement->montant_verse, 0, ',', ' ') }} FCFA</td>
                                            <td class="text-right text-danger">
                                                {{ number_format($versement->reste, 0, ',', ' ') }} FCFA</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center py-4 text-muted">Aucun versement
                                                enregistré pour le moment.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        /* Quick Actions styling */
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;
        }

        @media (min-width: 768px) {
        }
    </style>
@endsection
