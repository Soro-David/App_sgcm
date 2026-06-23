@extends('mairie.layouts.app')

@section('content')
    <div class="container py-2">
        <h4 class="fw-bold mb-4">Ajout d'un personnel</h4>
        <div class="card shadow-sm w-100 border-0">
            <div class="card-body">
                {{-- Messages de session --}}
                @if (session('error'))
                    <div class="alert alert-danger mb-4">
                        {{ session('error') }}
                    </div>
                @endif
                @if (session('success'))
                    <div class="alert alert-success mb-4">
                        {{ session('success') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('mairie.agents.store') }}">
                    @csrf
                    <div class="row">
                        <div class="col-12 mt-4 mb-3">
                            <div class="d-flex align-items-center">
                                <span class="fw-bold text-primary text-uppercase small me-3">Informations
                                    personnelles</span>
                                <div class="flex-grow-1 border-top border-primary opacity-25"></div>
                            </div>
                        </div>
                        {{-- Nom & Prénoms --}}
                        <div class="col-md-6 mb-4">
                            <label for="name" class="form-label">Nom & Prénoms <span
                                    class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" required
                                value="{{ old('name') }}">
                        </div>
                        {{-- Genre --}}
                        <div class="col-md-6 mb-4">
                            <label for="genre" class="form-label">Genre <span class="text-danger">*</span></label>
                            <select name="genre" id="genre" class="form-select" required>
                                <option value="" disabled selected>-- Sélectionnez le genre --</option>
                                <option value="masculin" {{ old('genre') == 'masculin' ? 'selected' : '' }}>Masculin
                                </option>
                                <option value="féminin" {{ old('genre') == 'féminin' ? 'selected' : '' }}>Féminin</option>
                            </select>
                        </div>

                        {{-- Date de naissance --}}
                        <div class="col-md-6 mb-4">
                            <label for="date_naissance" class="form-label">Date de naissance <span
                                    class="text-danger">*</span></label>
                            <input type="date" class="form-control @error('date_naissance') is-invalid @enderror"
                                id="date_naissance" name="date_naissance" required value="{{ old('date_naissance') }}">
                            @error('date_naissance')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        {{--                         
                        <div class="col-md-6 mb-4">
                            <label for="type_piece" class="form-label">Type de Pièce <span
                                    class="text-danger">*</span></label>
                            <select name="type_piece" id="type_piece" class="form-select" required>
                                <option value="" disabled selected>-- Sélectionnez un type --</option>
                                <option value="cni" {{ old('type_piece') == 'cni' ? 'selected' : '' }}>CNI</option>
                                <option value="passport" {{ old('type_piece') == 'passport' ? 'selected' : '' }}>Passeport
                                </option>
                                <option value="autre" {{ old('type_piece') == 'autre' ? 'selected' : '' }}>Autre</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-4">
                            <label for="numero_piece" class="form-label">N° de Pièce <span
                                    class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="numero_piece" name="numero_piece" required
                                value="{{ old('numero_piece') }}">
                        </div>  --}}

                        {{-- Numéro de pièce --}}
                        <div class="col-md-6 mb-4">
                            <label for="matricule" class="form-label">Matricule<span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="matricule" name="matricule" required
                                value="{{ old('matricule') }}">
                        </div>

                        {{-- Lieu d'habitation --}}
                        <div class="col-md-6 mb-4">
                            <label for="adresse" class="form-label">Lieu d'habitation <span
                                    class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="adresse" name="adresse" required
                                value="{{ old('adresse') }}">
                        </div>
                        {{-- Contact --}}
                        <div class="col-md-6 mb-4">
                            <label for="telephone1" class="form-label">Contact <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="telephone1" name="telephone1" maxlength="10"
                                required value="{{ old('telephone1') }}"
                                oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                        </div>
                        {{-- Adresse e-mail --}}
                        <div class="col-md-6 mb-4">
                            <label for="email" class="form-label">Adresse e-mail <span
                                    class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" required
                                value="{{ old('email') }}">
                        </div>
                        {{-- Type d'agent --}}
                        <div class="col-md-6 mb-4">
                            <label for="type_agent" class="form-label">Type d'agent <span
                                    class="text-danger">*</span></label>
                            <select name="type_agent" id="type_agent" class="form-select" required>
                                <option value="" disabled selected>-- Sélectionnez un type d'agent --</option>
                                <option value="responsable_financier"
                                    {{ old('type_agent') == 'responsable_financier' ? 'selected' : '' }}>
                                    Responsable de la régie</option>
                                <option value="caissier" {{ old('type_agent') == 'caissier' ? 'selected' : '' }}>
                                    Caissier</option>
                                <option value="finance" {{ old('type_agent') == 'finance' ? 'selected' : '' }}>
                                    Agent de la régie</option>
                            </select>
                        </div>
                        <div class="row g-3 mt-4">
                            <div class="col-12 mb-2">
                                <div class="d-flex align-items-center">
                                    <span class="fw-bold text-primary text-uppercase small me-3">Urgence & Contact</span>
                                    <div class="flex-grow-1 border-top border-primary opacity-25"></div>
                                </div>
                            </div>
                            
                            {{-- Nom Urgence --}}
                            <div class="col-md-4 mb-4">
                                <label for="nom_urgence" class="form-label">Nom complet</label>
                                <input type="text" class="form-control" id="nom_urgence" name="nom_urgence"
                                    value="{{ old('nom_urgence') }}" placeholder="Nom complet" required>
                            </div>

                            {{-- Filiation --}}
                            <div class="col-md-4 mb-4">
                                <x-select2-filiation :current-value="old('filiation')" />
                            </div>

                            {{-- Contact --}}
                            <div class="col-md-4 mb-4">
                                <label for="telephone2" class="form-label">Contact <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="telephone2" maxlength="10" minlength="10" name="telephone2"
                                    value="{{ old('telephone2') }}" oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                    placeholder="N° de téléphone" required>
                            </div>
                        </div>

                    </div>
                    <input type="hidden" name="mairie_ref" value="{{ $mairie->mairie_ref }}">
                    @if ($mairie->commune)
                        <input type="hidden" name="region" value="{{ $mairie->region }}">
                        <input type="hidden" name="commune" value="{{ $mairie->commune }}">
                    @endif


                    {{-- Boutons --}}
                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn primary-btn shadow-sm">
                            <i class="fa fa-save me-2"></i> Enregistrer le Personnel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
