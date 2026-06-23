@php
    // Récupère  l'agent de la mairie ou l'agent de finance connecté avec priorité aux rôles spécifiques.
    $agent =
        Auth::guard('agent')->user() ??
        (Auth::guard('financier')->user() ?? (Auth::guard('finance')->user() ?? Auth::guard('mairie')->user()));
@endphp

{{-- @dd($agent) --}}
{{-- Votre code Sidebar (CORRIGÉ) --}}

<nav class="sidebar sidebar-offcanvas " id="sidebar">
    <div class="d-flex flex-column justify-content-between h-100">
        <ul class="nav flex-column">
            <!-- Logo mobile/tablette sur le sidebar -->
            <li class="nav-item d-lg-none sidebar-logo-container bg-mairie">
                <img src="{{ asset('assets/images/logo_navbar.png') }}" alt="Logo SGTC">
            </li>
            <!-- Tableau de bord -->
            <li class="nav-item">
                <a class="nav-link" href="{{ route('mairie.dashboard.index') }}">
                    <i class="fas fa-home menu-icon me-2"></i>
                    <span class="menu-title">Tableau de bord</span>
                </a>
            </li>


            {{-- Pour les admins de la mairie --}}
            @if ($agent && $agent->role === 'admin')
                {{-- <li class="nav-item nav-category">Gestion personnel</li> --}}

                <li class="nav-item">
                    <a class="nav-link d-flex justify-content-between align-items-center" data-bs-toggle="collapse"
                        href="#menu-personnel" aria-expanded="false" aria-controls="menu-personnel">
                        <div>
                            <i class="fas fa-user-cog menu-icon"></i>
                            <span class="menu-title">Gestion personnel</span>
                        </div>
                        <i class="menu-arrow fas fa-angle-down rotate-icon"></i>
                    </a>
                    <div class="collapse" id="menu-personnel">
                        <ul class="nav flex-column sub-menu">
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('mairie.agents.create') }}">Ajouter</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('mairie.agents.index') }}">Liste</a>
                            </li>
                        </ul>
                    </div>
                </li>

                <li class="nav-item">
                    <a class="nav-link d-flex justify-content-between align-items-center" data-bs-toggle="collapse"
                        href="#menu-agents" aria-expanded="false" aria-controls="menu-agents">
                        <div>
                            <i class="fas fa-users menu-icon"></i>
                            <span class="menu-title">Gestion agents</span>
                        </div>
                        <i class="menu-arrow fas fa-angle-down rotate-icon"></i>
                    </a>
                    <div class="collapse" id="menu-agents">
                        <ul class="nav flex-column sub-menu">
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('mairie.agents.add_agent') }}">Ajouter</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('mairie.agents.list_agent') }}">Liste</a>
                            </li>
                        </ul>
                    </div>
                </li>


                <li class="nav-item">
                    <a class="nav-link" href="{{ route('mairie.secteurs.index') }}">
                        <i class="fas fa-layer-group menu-icon"></i>
                        <span class="menu-title">Secteurs d'activités</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="{{ route('mairie.profile.show') }}">
                        <i class="fas fa-building menu-icon"></i>
                        <span class="menu-title">Informations Mairie</span>
                    </a>
                </li>
            @endif


            {{-- Pour l'Admin Financier (ou rôle "financiers") --}}
            @if ($agent && ($agent->role === 'financiers' || ($agent instanceof \App\Models\Finance && $agent->role === 'admin')))
                <li class="nav-item">
                    <a class="nav-link d-flex justify-content-between align-items-center" data-bs-toggle="collapse"
                        href="#menu-agents-finance" aria-expanded="false" aria-controls="menu-agents-finance">
                        <div>
                            <i class="fas fa-users menu-icon"></i>
                            <span class="menu-title">Gestion des Agents</span>
                        </div>
                        <i class="menu-arrow fas fa-angle-down rotate-icon"></i>
                    </a>
                    <div class="collapse" id="menu-agents-finance">
                        <ul class="nav flex-column sub-menu">
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('mairie.finance.create') }}">Ajouter agent</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('mairie.finance.index') }}">Liste agent</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('mairie.agents.programme_agent') }}">Programmer
                                    Terrain</a>
                            </li>
                        </ul>
                    </div>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="{{ route('mairie.taxe.index') }}">
                        <i class="fas fa-file-invoice-dollar menu-icon"></i>
                        <span class="menu-title">Gestion des taxes</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link d-flex justify-content-between align-items-center" data-bs-toggle="collapse"
                        href="#menu-paiement" aria-expanded="false" aria-controls="menu-paiement">
                        <div>
                            <i class="fas fa-coins menu-icon"></i>
                            <span class="menu-title">Flux de la régie</span>
                        </div>
                        <i class="menu-arrow fas fa-angle-down rotate-icon"></i>
                    </a>
                    <div class="collapse" id="menu-paiement">
                        <ul class="nav flex-column sub-menu">
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('mairie.encaissement.index') }}">Encaissements
                                    Terrain</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('mairie.paiement.index') }}">Paiements Taxes</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('mairie.recharge.history.index') }}">Rechargements</a>
                            </li>
                        </ul>
                    </div>
                </li>

                <li class="nav-item">
                    <a class="nav-link d-flex justify-content-between align-items-center" data-bs-toggle="collapse"
                        href="#menu-versements" aria-expanded="false" aria-controls="menu-versements">
                        <div>
                            <i class="fas fa-receipt menu-icon"></i>
                            <span class="menu-title">Comptabilité</span>
                        </div>
                        <i class="menu-arrow fas fa-angle-down rotate-icon"></i>
                    </a>
                    <div class="collapse" id="menu-versements">
                        <ul class="nav flex-column sub-menu">
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('mairie.versements.create') }}">Saisir
                                    Versement</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('mairie.versements.index') }}">Historique
                                    Versements</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('mairie.recette.index') }}">Journal Recettes</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('mairie.depense.index') }}">Journal Dépenses</a>
                            </li>
                        </ul>
                    </div>
                </li>
            @endif

            @if ($agent && $agent->role === 'finance')
                {{-- <li class="nav-item">
                    <a class="nav-link d-flex justify-content-between align-items-center" data-bs-toggle="collapse"
                        href="#menu-agents-finance" aria-expanded="false" aria-controls="menu-agents-finance">
                        <div>
                            <i class="fas fa-users menu-icon"></i>
                            <span class="menu-title">Gestion agents</span>
                        </div>
                        <i class="menu-arrow fas fa-angle-down rotate-icon"></i>
                    </a>
                    <div class="collapse" id="menu-agents-finance">
                        <ul class="nav flex-column sub-menu">
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('mairie.finance.create') }}">Ajouter</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('mairie.finance.index') }}">Liste</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('mairie.agents.programme_agent') }}">Programmer un
                                    agent</a>
                            </li>
                        </ul>
                    </div>
                </li> --}}

                <li class="nav-item">
                    <a class="nav-link" href="{{ route('mairie.taxe.index') }}">
                        <i class="fas fa-file-invoice-dollar menu-icon"></i>
                        <span class="menu-title">Gestion des taxes</span>
                    </a>
                </li>



                <li class="nav-item">
                    <a class="nav-link d-flex justify-content-between align-items-center" data-bs-toggle="collapse"
                        href="#menu-paiement" aria-expanded="false" aria-controls="menu-paiement">
                        <div>
                            <i class="fas fa-coins menu-icon"></i>
                            <span class="menu-title">Paiement</span>
                        </div>
                        <i class="menu-arrow fas fa-angle-down rotate-icon"></i>
                    </a>
                    <div class="collapse" id="menu-paiement">
                        <ul class="nav flex-column sub-menu">
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('mairie.encaissement.index') }}">Liste des
                                    encaissements</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('mairie.paiement.index') }}">Liste de
                                    payements</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('mairie.recharge.history.index') }}">Rechargements</a>
                            </li>
                        </ul>
                    </div>
                </li>

                {{-- <li class="nav-item nav-category">Gestion des taxes</li> --}}

                <li class="nav-item">
                    <a class="nav-link d-flex justify-content-between align-items-center" data-bs-toggle="collapse"
                        href="#menu-versements" aria-expanded="false" aria-controls="menu-versements">
                        <div>
                            <i class="fas fa-receipt menu-icon"></i>
                            <span class="menu-title">Gestion Versements</span>
                        </div>
                        <i class="menu-arrow fas fa-angle-down rotate-icon"></i>
                    </a>
                    <div class="collapse" id="menu-versements">
                        <ul class="nav flex-column sub-menu">
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('mairie.versements.create') }}">Faire
                                    versement</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('mairie.versements.index') }}">Historique
                                    versements</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('mairie.recette.index') }}">Journal de recette</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('mairie.depense.index') }}">Journal de dépense</a>
                            </li>
                        </ul>
                    </div>
                </li>
            @endif
            {{-- Pour les caissiers --}}
            @if ($agent && ($agent->role === 'caisié' || $agent->role === 'caissier'))
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('mairie.caisse.mes_encaissements') }}">
                        <i class="fa-solid fa-receipt menu-icon"></i>
                        <span class="menu-title">Mes encaissements</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('mairie.caisse.index') }}">
                        <i class="fas fa-user-plus menu-icon"></i>
                        <span class="menu-title">Faire un encaissement</span>
                    </a>
                </li>
                {{-- <li class="nav-item">
                    <a class="nav-link" href="{{ route('mairie.commerce.index') }}">
                        <i class="fa-solid fa-list menu-icon"></i>
                        <span class="menu-title">Liste des contribuable</span>
                    </a>
                </li> --}}
            @endif

                        {{-- Menu commun Agents en attente (Visible pour Admin et Financiers) --}}
            @if ($agent && in_array($agent->role, ['admin', 'financiers', 'finance']))
                @php
                    $isPending = isset($pendingAgentsCount) && $pendingAgentsCount > 0;
                @endphp
                <li class="nav-item">
                    <a class="nav-link d-flex align-items-center justify-content-between"
                        href="{{ route('mairie.agents.pending') }}" style="position:relative;">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-user-clock menu-icon" style="{{ $isPending ? 'color:#ff8c00;' : '' }}"></i>
                            <span class="menu-title" style="{{ $isPending ? 'color:#ff8c00;font-weight:600;' : '' }}">Agents en attente</span>
                        </div>
                        @if($isPending)
                            <span class="pending-badge-sidebar">{{ $pendingAgentsCount }}</span>
                        @else
                            <span class="badge badge-light" style="font-size: 0.75rem; border-radius: 5px; background-color: #27ae60;">0</span>
                        @endif
                    </a>
                </li>
            @endif
            <!-- Liste des Commerçants -->
            {{-- <li class="nav-item nav-category">Contribuable</li> --}}
            <li class="nav-item">
                <a class="nav-link" href="{{ route('mairie.commerce.index') }}">
                    <i class="fa-solid fa-list menu-icon"></i>
                    <span class="menu-title">Liste des contribuables</span>
                </a>
            </li>
            {{-- <li class="nav-item">
                <a class="nav-link" href="{{ route('mairie.profile.show') }}">
                    <i class="fa-solid fa-user-circle menu-icon"></i>
                    <span class="menu-title">Mon profil</span>
                </a>
            </li> --}}
        </ul>

        <!-- Déconnexion -->
        {{-- <div class="mt-5 mb-3 px-3">
            <form id="logout-form-sidebar" method="POST" action="">
                @csrf
                <button type="submit" class="btn btn-outline-danger w-100">
                    Déconnexion <i class="fas fa-sign-out-alt me-2"></i>
                </button>
            </form>
        </div> --}}

        <div class="mt-auto mb-3 px-2 logout-container">
            <form method="POST" action="{{ route('mairie.logout') }}">
                @csrf
                <button type="submit"
                    class="btn btn-outline-danger w-100 d-flex align-items-center justify-content-center logout-btn">
                    <i class="fas fa-sign-out-alt logout-icon"></i>
                    <span class="logout-text ms-2">Déconnexion</span>
                </button>
            </form>
        </div>
    </div>
</nav>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        const clockElement = document.getElementById('real-time-clock');

        if (clockElement) {

            function updateClock() {
                const now = new Date();

                const options = {
                    weekday: 'long',
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                };

                let formattedTime = now.toLocaleString('fr-FR', options);

                formattedTime = formattedTime.charAt(0).toUpperCase() + formattedTime.slice(1);

                clockElement.textContent = formattedTime;
            }

            updateClock();

            setInterval(updateClock, 1000);
        }
    });
</script>
