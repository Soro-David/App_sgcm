@extends('agent.layouts.app')

@section('content')
    <div class="card m-4">
        <div class="modal-header justify-content-center">
            <h2 class="modal-title">Ajout d'un contribuable</h2>
        </div>
        <div class="card-body p-4">
            <div class="container mt-4">
                <form id="addCommerceForm" method="POST" action="{{ route('agent.contribuable.store') }}"
                    enctype="multipart/form-data">
                    @csrf


                    @if (session('error'))
                        <div class="alert alert-danger">
                            {{ session('error') }}
                        </div>
                    @endif
                    @if (session('success'))
                        <div class="alert alert-success">
                            {{ session('success') }}
                        </div>
                    @endif

                    <div class="modal-body">
                        {{-- Section des photos en haut --}}
                        <div class="row g-3 mb-4">
                            <!-- Photo de Profil - Centrée en haut -->
                            <div class="col-12 d-flex justify-content-center">
                                <div class="photo-profil-container text-center">
                                    <div class="photo-profil-circle position-relative">
                                        <img id="preview_profil" src="{{ asset('images/default_avatar.jpg') }}"
                                            alt="Profil" class="img-profil">
                                        <button type="button" id="upload_profil" class="btn-camera-profil">
                                            <i class="fa fa-camera"></i>
                                        </button>
                                    </div>
                                    <label class="form-label mt-2 photo-label">Photo de profil</label>
                                    <input type="file" accept="image/*" class="d-none" id="photo_profil"
                                        name="photo_profil">
                                </div>
                            </div>

                            <!-- Photos des pièces - Côte à côte -->
                            <div class="col-md-6">
                                <div class="photo-piece-container mt-4">
                                    <div class="photo-piece-box">
                                        <img id="preview_recto" src="{{ asset('images/idrecto.jpg') }}" alt="Pièce Recto"
                                            class="img-piece">
                                        <div class="photo-piece-overlay">
                                            <button type="button" id="upload_recto" class="btn-upload-piece">
                                                <i class="fa fa-plus"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <label class="form-label mt-2 text-center photo-label-piece">Photo de la pièce
                                        Recto</label>
                                    <input type="file" accept="image/*" class="d-none" id="photo_recto"
                                        name="photo_recto">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="photo-piece-container mt-4">
                                    <div class="photo-piece-box">
                                        <img id="preview_verso" src="{{ asset('images/default_piece_verso.jpg') }}"
                                            alt="Pièce Verso" class="img-piece">
                                        <div class="photo-piece-overlay">
                                            <button type="button" id="upload_verso" class="btn-upload-piece">
                                                <i class="fa fa-plus"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <label class="form-label mt-2 text-center photo-label-piece">Photo de la pièce
                                        Verso</label>
                                    <input type="file" accept="image/*" class="d-none" id="photo_verso"
                                        name="photo_verso">
                                </div>
                            </div>
                        </div>

                        {{-- Section du formulaire en deux colonnes --}}
                        <div class="row g-3 mt-3">
                            <div class="col-md-6">
                                <label for="nom" class="form-label">Nom & Prénom <span
                                    class="text-danger">*</span> </label>
                                <input type="text" class="form-control" id="nom" name="nom" required
                                    value="{{ old('nom') }}">
                            </div>

                            <div class="col-md-6">
                                <label for="num_commerce" class="form-label">Numéro de commerce <span
                                    class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="num_commerce" name="num_commerce"
                                    value="{{ $num_commerce }}" readonly>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Adresse E-mail </label>
                                <input type="email" class="form-control" id="email" name="email"
                                    value="{{ old('email') }}">
                            </div>
                            <div class="col-md-6">
                                <label for="telephone" class="form-label">Numéro de Téléphone <span
                                    class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="telephone" maxlength="10" minlength="10"
                                    name="telephone" value="{{ old('telephone') }}"
                                    oninput="this.value = this.value.replace(/[^0-9]/g, '');" required>
                            </div>
                            <div class="col-md-6">
                                <label for="adresse" class="form-label">Adresse <span
                                    class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="adresse" name="adresse"
                                    value="{{ old('adresse') }}">
                            </div>
                            <div class="col-md-6">
                                <label for="secteur_id" class="form-label">Secteur d'activités <span
                                    class="text-danger">*</span></label>
                                <select name="secteur_id" id="secteur_id" class="form-select" required>
                                    <option value="" disabled selected>-- Sélectionnez un secteur --</option>
                                    @foreach ($nomsSecteurs as $secteur)
                                        <option value="{{ $secteur['id'] }}">{{ $secteur['nom'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 d-flex align-items-end">
                                <div class="flex-grow-1 me-2">
                                    <label for="type_contribuable" class="form-label">Type Contribuable <span
                                    class="text-danger">*</span></label>
                                    <select name="type_contribuable_id" id="type_contribuable"
                                        class="form-select select2-com w-100" required>
                                        <option value="" disabled selected>-- Sélectionnez un type --</option>
                                        @foreach ($type_contribuables as $type_contribuable)
                                            <option value="{{ $type_contribuable->id }}">
                                                {{ $type_contribuable->libelle }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="button" class="btn btn-outline-success mt-2" data-bs-toggle="modal"
                                    data-bs-target="#addTypeModal">
                                    +
                                </button>
                            </div>
                            <div class="col-md-6">
                                <label for="taxe_ids" class="form-label">Taxe(s) applicable(s) <span
                                    class="text-danger">*</span></label>
                                <select name="taxe_ids[]" id="taxe_ids" class="form-select select2 w-100" multiple
                                    required>
                                    @foreach ($taxes as $taxe)  
                                        <option value="{{ $taxe->id }}">{{ $taxe->nom }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="type_piece" class="form-label">Type de pièce <span
                                    class="text-danger">*</span></label>
                                <select name="type_piece" id="type_piece" class="form-select" required>
                                    <option value="" disabled selected>-- Sélectionnez --</option>
                                    <option value="cni">CNI</option>
                                    <option value="attestation">Attestation</option>
                                    <option value="passeport">Passeport</option>
                                    <option value="consulaire">Consulaire</option>
                                    <option value="autre">Autre</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="numero_piece" class="form-label">N° Pièce <span
                                    class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="numero_piece" name="numero_piece"
                                    value="{{ old('numero_piece') }}">
                            </div>
                             {{-- Date de naissance --}}
                        <div class="col-md-4 mb-4">
                            <label for="date_naissance" class="form-label">Date de naissance <span
                                    class="text-danger">*</span></label>
                            <input type="date" class="form-control @error('date_naissance') is-invalid @enderror"
                                id="date_naissance" name="date_naissance" required value="{{ old('date_naissance') }}">
                            @error('date_naissance')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                            <div class="col-md-4 d-none" id="autre_type_piece_container">
                                <label for="autre_type_piece" class="form-label">Précisez le type de pièce</label>
                                <input type="text" class="form-control" id="autre_type_piece" name="autre_type_piece"
                                    placeholder="Type de pièce">
                            </div>
                        </div><br>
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
                                <label for="telephone2" class="form-label">Contact</label>
                                <input type="text" class="form-control" id="telephone2" maxlength="10" minlength="10" name="telephone2"
                                    value="{{ old('telephone2') }}" oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                    placeholder="N° de téléphone" required>
                            </div>
                        </div>

                        <input type="hidden" name="agent_id" value="{{ optional($agent)->id }}">
                        <input type="hidden" name="mairie_ref" value="{{ optional($agent)->mairie_ref }}">

                        <div class="modal-footer d-flex justify-content-end">
                            <button type="submit" class="btn btn-primar px-4 mt-4">
                                <i class="fas fa-save me-2"></i>Enregistrer
                            </button>
                        </div>
                </form>
            </div>
        </div>
    </div>
    @include('agent.contribuable.partials.add_contribuable')
@endsection



@push('js')
    <script src="{{ asset('assets/js/agent_commerce_create.js') }}"></script>
@endpush
