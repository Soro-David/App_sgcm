<?php

namespace App\Http\Controllers\Mairie;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Commune;
use App\Models\Finance;
use App\Models\Financier;
use App\Models\Mairie;
use App\Models\Secteur;
use App\Models\Taxe;
use App\Notifications\AgentInvitationNotification;
use App\Notifications\MairieAgentInvitationNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class AgentController extends Controller
{
    public function index(Request $request)
    {
        // dd($request);
        $regions = Commune::select('region')->distinct()->orderBy('region', 'asc')->get();
        $agent = Auth::guard('mairie')->user();
        $mairie_ref = $agent->mairie_ref;

        return view('mairie.agents.index', compact('regions', 'mairie_ref'));
    }

    public function programer_agent()
    {
        $admin = Auth::guard('mairie')->user();

        $agents = Agent::join('mairies', 'agents.mairie_ref', '=', 'mairies.mairie_ref')
            ->where('mairies.commune', $admin->commune)
            ->where('mairies.region', $admin->region)
            ->select('agents.*')
            ->distinct()
            ->get();

        $taxes = Taxe::join('mairies', 'taxes.mairie_ref', '=', 'mairies.mairie_ref')
            ->where('mairies.commune', $admin->commune)
            ->where('mairies.region', $admin->region)
            ->select('taxes.*')
            ->distinct()
            ->get();

        $secteurs = Secteur::join('mairies', 'secteurs.mairie_ref', '=', 'mairies.mairie_ref')
            ->where('mairies.commune', $admin->commune)
            ->where('mairies.region', $admin->region)
            ->select('secteurs.*')
            ->distinct()
            ->get();

        // dd($agents, $taxes, $secteurs);

        return view('mairie.agents.programme_agent', compact('agents', 'taxes', 'secteurs'));
    }

    public function storeProgramme(Request $request)
    {
        $request->validate([
            'id' => 'nullable|exists:agents,id',
            'agent_id' => 'required|exists:agents,id',
            'taxe_ids' => 'required|array',
            'taxe_ids.*' => 'exists:taxes,id',
            'secteur_id' => 'required|exists:secteurs,id',
        ]);

        $agentId = $request->id ?: $request->agent_id;
        $agent = Agent::findOrFail($agentId);

        // On stocke taxe_ids comme tableau JSON (champ taxe_id)
        $agent->taxe_id = $request->taxe_ids;

        // secteur_id est une valeur unique, donc on peut stocker en tableau avec 1 seul élément
        $agent->secteur_id = [$request->secteur_id];

        $agent->save();

        $message = $request->id ? 'Programme de l\'agent mis à jour avec succès.' : 'Taxes assignées avec succès à l\'agent.';

        return redirect()->route('mairie.agents.programme_agent')->with('success', $message);
    }

    public function get_list_programmes(Request $request)
    {
        if ($request->ajax()) {

            // Récupérer la mairie connectée
            $mairie_ref = Auth::guard('mairie')->user()->mairie_ref;

            // Filtrer les agents par mairie_ref
            $data = Agent::where('mairie_ref', $mairie_ref)
                ->whereNotNull('taxe_id')
                ->latest()
                ->get();

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('secteur', function ($row) {
                    $secteur_id = is_array($row->secteur_id) ? ($row->secteur_id[0] ?? null) : $row->secteur_id;
                    $secteur = $secteur_id ? Secteur::find($secteur_id) : null;

                    return $secteur ? $secteur->nom : 'Non défini';
                })
                ->addColumn('taxes', function ($row) {
                    if (! empty($row->taxe_id)) {
                        $taxeNames = Taxe::whereIn('id', $row->taxe_id)->pluck('nom')->implode(', ');

                        return $taxeNames;
                    }

                    return 'Aucune';
                })
                ->addColumn('action', function ($row) {
                    $editUrl = route('mairie.agents.edit_programme', $row->id);
                    $deleteUrl = route('mairie.agents.destroy_programme', $row->id);

                    return '<div class="action-buttons">
                                <button class="btn-table-action edit-programme" data-url="'.$editUrl.'" style="background-color: #ff8c00 !important;" title="Modifier"><i class="fa-regular fa-pen-to-square"></i></button>
                                <button class="btn-table-action delete delete-programme" data-url="'.$deleteUrl.'" style="background-color: #dc3545 !important;" title="Supprimer"><i class="fa-solid fa-trash"></i></button>
                            </div>';
                })
                ->rawColumns(['action'])
                ->make(true);
        }
    }

    public function store(Request $request)
    {
        // dd($request);
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'genre' => 'required|in:masculin,féminin',
            'date_naissance' => 'required|date_format:Y-m-d|before:-16 years|after:1900-01-01',
            'type_piece' => 'nullable|string|max:50',
            'numero_piece' => 'nullable|string|max:100',
            'matricule' => 'required|string|max:100',
            'type_agent' => 'required|string|max:50',
            'adresse' => 'required|string|max:255',
            'telephone1' => 'required|string|max:20',
            'telephone2' => 'nullable|string|max:20',
            'email' => [
                'required',
                'email',
                'max:255',
                function ($attribute, $value, $fail) {
                    $exists = Mairie::where('email', $value)->exists() || Finance::where('email', $value)->exists() || Financier::where('email', $value)->exists();
                    if ($exists) {
                        $fail('Cette adresse e-mail est déjà utilisée.');
                    }
                },
            ],
            'filiation' => 'required|string|max:255',
            'nom_urgence' => 'required|string|max:200',
            'mairie_ref' => 'required|exists:mairies,mairie_ref',
            'region' => 'required|string',
            'commune' => 'required|string',
        ], [
            'date_naissance.before' => 'il Doit avoir au moins 16 ans',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Cette Adresse mail est deja utiliser pour un compte, utiliser une autre adresse SVP');
        }

        // dd($request->all());
        $otp = random_int(100000, 999999);

        try {
            $currentUser = Auth::guard('mairie')->user() ?: Auth::guard('finance')->user();
            $added_by = $currentUser->name.' ('.($currentUser->role ?? 'admin').')';

            // dd($added_by, $request->all());
            if ($request->type_agent === 'responsable_financier') {
                $agent = Financier::create([
                    'name' => $request->name,
                    'genre' => $request->genre,
                    'date_naissance' => $request->date_naissance,
                    'type_piece' => $request->type_piece,
                    'numero_piece' => $request->numero_piece,
                    'matricule' => $request->matricule,
                    'role' => 'financiers',
                    'adresse' => $request->adresse,
                    'telephone1' => $request->telephone1,
                    'telephone2' => $request->telephone2,
                    'email' => $request->email,
                    'filiation' => $request->filiation,
                    'nom_urgence' => $request->nom_urgence,
                    'otp_code' => $otp,
                    'otp_expires_at' => now()->addHours(48),
                    'mairie_ref' => $request->mairie_ref,
                    'region' => $request->region,
                    'commune' => $request->commune,
                    'status' => 'pending',
                    'added_by' => $added_by,
                ]);
            } elseif (in_array($request->type_agent, ['caissier', 'finance'])) {
                $agent = Finance::create([
                    'name' => $request->name,
                    'genre' => $request->genre,
                    'date_naissance' => $request->date_naissance,
                    'type_piece' => $request->type_piece,
                    'numero_piece' => $request->numero_piece,
                    'matricule' => $request->matricule,
                    'role' => $request->type_agent,
                    'adresse' => $request->adresse,
                    'telephone1' => $request->telephone1,
                    'telephone2' => $request->telephone2,
                    'email' => $request->email,
                    'filiation' => $request->filiation,
                    'nom_urgence' => $request->nom_urgence,
                    'otp_code' => $otp,
                    'otp_expires_at' => now()->addHours(48),
                    'mairie_ref' => $request->mairie_ref,
                    'region' => $request->region,
                    'commune' => $request->commune,
                    'status' => 'pending',
                    'added_by' => $added_by,
                ]);
            } else {
                $agent = Mairie::create([
                    'name' => $request->name,
                    'genre' => $request->genre,
                    'date_naissance' => $request->date_naissance,
                    'type_piece' => $request->type_piece,
                    'numero_piece' => $request->numero_piece,
                    'matricule' => $request->matricule,
                    'role' => $request->type_agent,
                    'adresse' => $request->adresse,
                    'telephone1' => $request->telephone1,
                    'telephone2' => $request->telephone2,
                    'email' => $request->email,
                    'filiation' => $request->filiation,
                    'nom_urgence' => $request->nom_urgence,
                    'remember_token' => $request->_token,
                    'otp_code' => $otp,
                    'otp_expires_at' => now()->addHours(48),
                    'mairie_ref' => $request->mairie_ref,
                    'region' => $request->region,
                    'commune' => $request->commune,
                    'added_by' => $added_by,
                ]);
            }

            $agent->notify(new MairieAgentInvitationNotification($otp));

            return redirect()->route('mairie.agents.index')
                ->with('success', 'Le personnel a été ajouté avec succès. Un e-mail d’invitation a été envoyé.');
        } catch (\Illuminate\Database\QueryException $e) {
            $errorCode = $e->errorInfo[1] ?? null;
            if ($errorCode == 1292) {
                return redirect()->back()->withInput()->with('error', 'Le format de la date est invalide. Veuillez vérifier les dates saisies.');
            } elseif ($errorCode == 1062) {
                return redirect()->back()->withInput()->with('error', 'Une information saisie existe déjà (ex: e-mail, téléphone).');
            }
            return redirect()->back()->withInput()->with('error', 'Erreur de base de données : une information fournie est incorrecte.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', "Erreur inattendue lors de l’enregistrement : {$e->getMessage()}");
        }
    }

    public function show(string $id)
    {
        //
    }

    /**
     * Affiche les détails d'une mairie spécifique.
     * (Actuellement vide)
     */
    public function list_agent(Request $request)
    {
        return view('mairie.agents.list_agent');
    }

    public function add_agent(Request $request)
    {
        $mairie = Auth::guard('mairie')->user();

        if (! $mairie) {
            return redirect()->route('login.mairie')
                ->with('error', 'Vous devez être connecté pour ajouter un agent.');
        }

        return view('mairie.agents.add_agent', compact('mairie'));
    }

    public function store_agent(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'genre' => 'required|in:masculin,féminin',
            'date_naissance' => 'required|date_format:Y-m-d|before:-16 years|after:1900-01-01',
            'type_piece' => 'nullable|string|max:50',
            'numero_piece' => 'nullable|string|max:100',
            'matricule' => 'required|string|max:100',
            'type_agent' => 'required|string|max:50',
            'adresse' => 'required|string|max:255',
            'telephone1' => 'required|string|max:20',
            'telephone2' => 'nullable|string|max:20',
            'email' => [
                'required',
                'email',
                'max:255',

            ],
            'filiation' => 'required|string|max:255',
            'nom_urgence' => 'required|string|max:200',
            'mairie_ref' => 'required|exists:mairies,mairie_ref',

        ], [
            'date_naissance.before' => 'il Doit avoir au moins 16 ans',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $otp = random_int(100000, 999999);

        try {
            $currentUser = Auth::guard('mairie')->user() ?? Auth::guard('finance')->user();
            $added_by = $currentUser->name.' ('.($currentUser->role ?? 'admin').')';

            $agent = Agent::create([
                'name' => $request->name,
                'genre' => $request->genre,
                'date_naissance' => $request->date_naissance,
                'type_piece' => $request->type_piece,
                'numero_piece' => $request->numero_piece,
                'matricule' => $request->matricule,
                'type' => $request->type_agent,
                'adresse' => $request->adresse,
                'telephone1' => $request->telephone1,
                'telephone2' => $request->telephone2,
                'email' => $request->email,
                'filiation' => $request->filiation,
                'nom_urgence' => $request->nom_urgence,
                'remember_token' => $request->_token,
                'otp_code' => $otp,
                'otp_expires_at' => now()->addHours(48),
                'mairie_ref' => $request->mairie_ref,
                'added_by' => $added_by,
            ]);

            $agent->notify(new AgentInvitationNotification($otp));

            return redirect()->route('mairie.agents.list_agent')
                ->with('success', "L'agent a été ajouté avec succès. Un e-mail d'invitation a été envoyé.");
        } catch (\Illuminate\Database\QueryException $e) {
            $errorCode = $e->errorInfo[1] ?? null;
            if ($errorCode == 1292) {
                return redirect()->back()->withInput()->with('error', 'Le format de la date est invalide. Veuillez vérifier les dates saisies.');
            } elseif ($errorCode == 1062) {
                return redirect()->back()->withInput()->with('error', 'Une information saisie existe déjà (ex: e-mail, téléphone).');
            }
            return redirect()->back()->withInput()->with('error', 'Erreur de base de données : une information fournie est incorrecte.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Erreur inattendue lors de l’enregistrement : '.$e->getMessage());
        }
    }

    public function edit(string $id)
    {
        $agent = Agent::with('commune')->findOrFail($id);

        $regions = Commune::select('region')->distinct()->orderBy('region', 'asc')->get();

        $regionActuelle = $agent->commune;

        // $communesDeLaRegion = [];
        // if ($regionActuelle) {
        //     $communesDeLaRegion = Commune::where('region', $regionActuelle->region)->orderBy('nom', 'asc')->get();
        // }
        // On récupère toutes les communes pour l'instant ou on gère dynamiquement si besoin
        // Pour modifier un agent de mairie, souvent la région/commune ne change pas, ou alors on garde la logique existante.
        // Ici on simplifie pour correspondre à add_agent qui n'a pas de sélecteur de région/commune visible (c'est caché ou auto).

        return view('mairie.agents.edit_agent', compact(
            'agent',
            'regions'
        ));
    }

    public function editPersonnel(string $id)
    {
        // Rechercher le personnel dans les 3 tables
        $personnel = null;
        $source = null;

        // Vérifier dans Mairie
        $mairie = Mairie::find($id);
        if ($mairie) {
            $personnel = $mairie;
            $source = 'mairies';
        }

        // Vérifier dans Finance
        if (! $personnel) {
            $finance = Finance::find($id);
            if ($finance) {
                $personnel = $finance;
                $source = 'finances';
            }
        }

        // Vérifier dans Financier
        if (! $personnel) {
            $financier = Financier::find($id);
            if ($financier) {
                $personnel = $financier;
                $source = 'financiers';
            }
        }

        if (! $personnel) {
            return redirect()->route('mairie.agents.index')
                ->with('error', 'Personnel non trouvé.');
        }

        return view('mairie.agents.edit_personnel', compact('personnel', 'source'));
    }

    public function updatePersonnel(Request $request, string $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'genre' => 'required|in:masculin,féminin',
            'date_naissance' => 'required|date_format:Y-m-d|before:-16 years|after:1900-01-01',
            'type_piece' => 'nullable|string|max:50',
            'numero_piece' => 'nullable|string|max:100',
            'type_agent' => 'required|string|max:50',
            'adresse' => 'required|string|max:255',
            'matricule' => 'nullable|string|max:100',
            'filiation' => 'nullable|string|max:255',
            'nom_urgence' => 'nullable|string|max:200',
            'telephone1' => 'required|string|max:20',
            'telephone2' => 'nullable|string|max:20',
            'email' => 'required|email|max:255',
        ], [
            'date_naissance.before' => 'il Doit avoir au moins 16 ans',
        ]);

        try {
            $updated = false;

            // Chercher dans Mairie
            $mairie = Mairie::find($id);
            if ($mairie) {
                $mairie->update([
                    'name' => $request->name,
                    'genre' => $request->genre,
                    'date_naissance' => $request->date_naissance,
                    'type_piece' => $request->type_piece,
                    'numero_piece' => $request->numero_piece,
                    'adresse' => $request->adresse,
                    'matricule' => $request->matricule,
                    'filiation' => $request->filiation,
                    'nom_urgence' => $request->nom_urgence,
                    'telephone1' => $request->telephone1,
                    'telephone2' => $request->telephone2,
                    'email' => $request->email,
                ]);
                $updated = true;
            }

            // Chercher dans Finance
            if (! $updated) {
                $finance = Finance::find($id);
                if ($finance) {
                    $finance->update([
                        'name' => $request->name,
                        'genre' => $request->genre,
                        'date_naissance' => $request->date_naissance,
                        'type_piece' => $request->type_piece,
                        'numero_piece' => $request->numero_piece,
                        'role' => $request->type_agent,
                        'adresse' => $request->adresse,
                        'matricule' => $request->matricule,
                        'filiation' => $request->filiation,
                        'nom_urgence' => $request->nom_urgence,
                        'telephone1' => $request->telephone1,
                        'telephone2' => $request->telephone2,
                        'email' => $request->email,
                    ]);
                    $updated = true;
                }
            }

            // Chercher dans Financier
            if (! $updated) {
                $financier = Financier::find($id);
                if ($financier) {
                    $financier->update([
                        'name' => $request->name,
                        'genre' => $request->genre,
                        'date_naissance' => $request->date_naissance,
                        'type_piece' => $request->type_piece,
                        'numero_piece' => $request->numero_piece,
                        'adresse' => $request->adresse,
                        'matricule' => $request->matricule,
                        'filiation' => $request->filiation,
                        'nom_urgence' => $request->nom_urgence,
                        'telephone1' => $request->telephone1,
                        'telephone2' => $request->telephone2,
                        'email' => $request->email,
                    ]);
                    $updated = true;
                }
            }

            if ($updated) {
                return redirect()->route('mairie.agents.index')
                    ->with('success', 'Personnel mis à jour avec succès.');
            }

            return redirect()->back()
                ->with('error', 'Personnel non trouvé.');

        } catch (\Illuminate\Database\QueryException $e) {
            $errorCode = $e->errorInfo[1] ?? null;
            if ($errorCode == 1292) {
                return redirect()->back()->withInput()->with('error', 'Le format de la date est invalide. Veuillez vérifier les dates saisies.');
            } elseif ($errorCode == 1062) {
                return redirect()->back()->withInput()->with('error', 'Une information saisie existe déjà (ex: e-mail, téléphone).');
            }
            return redirect()->back()->withInput()->with('error', 'Erreur de base de données : une information fournie est incorrecte.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Erreur inattendue lors de la mise à jour : '.$e->getMessage());
        }
    }

    public function create(Request $request)
    {
        $mairie = Auth::guard('mairie')->user();
        $regions = Commune::select('region')->distinct()->orderBy('region', 'asc')->get();

        if (! $mairie) {
            return redirect()->route('login.mairie')
                ->with('error', 'Vous devez être connecté pour ajouter un agent.');
        }

        $mairie->load('commune');

        if (! $mairie->commune) {
            return redirect()->back()
                ->with('error', 'Aucune commune n\'est associée à votre mairie. Veuillez contacter l\'administrateur.');
        }

        return view('mairie.agents.create', compact('regions', 'mairie'));
    }

    public function update(Request $request, string $id)
    {
        $agent = Agent::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'genre' => 'required|in:masculin,féminin',
            'date_naissance' => 'required|date_format:Y-m-d|before:-16 years|after:1900-01-01',
            'matricule' => 'required|string|max:100',
            'type_agent' => 'required|string|max:50',
            'adresse' => 'required|string|max:255',
            'telephone1' => 'required|string|max:20',
            'telephone2' => 'nullable|string|max:20',
            'email' => 'required|email|max:255',
            'filiation' => 'required|string|max:255',
            'nom_urgence' => 'required|string|max:200',
        ], [
            'date_naissance.before' => 'il Doit avoir au moins 16 ans',
        ]);

        try {
            $agent->update([
                'name' => $request->name,
                'genre' => $request->genre,
                'date_naissance' => $request->date_naissance,
                'matricule' => $request->matricule,
                'type' => $request->type_agent,
                'adresse' => $request->adresse,
                'telephone1' => $request->telephone1,
                'telephone2' => $request->telephone2,
                'email' => $request->email,
                'filiation' => $request->filiation,
                'nom_urgence' => $request->nom_urgence,
            ]);

            return redirect()->route('mairie.agents.list_agent')->with('success', "L'agent a été mis à jour avec succès.");
        } catch (\Illuminate\Database\QueryException $e) {
            $errorCode = $e->errorInfo[1] ?? null;
            if ($errorCode == 1292) {
                return redirect()->back()->withInput()->with('error', 'Le format de la date est invalide. Veuillez vérifier les dates saisies.');
            } elseif ($errorCode == 1062) {
                return redirect()->back()->withInput()->with('error', 'Une information saisie existe déjà (ex: e-mail, téléphone).');
            }
            return redirect()->back()->withInput()->with('error', 'Erreur de base de données : une information fournie est incorrecte.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Erreur inattendue lors de la mise à jour : '.$e->getMessage());
        }
    }

    public function editProgramme(string $id)
    {
        $admin = Auth::guard('mairie')->user();

        // Récupérer l'agent avec ses données
        $agent = Agent::findOrFail($id);

        // Récupérer les listes pour les selects
        $agents = Agent::join('mairies', 'agents.mairie_ref', '=', 'mairies.mairie_ref')
            ->where('mairies.commune', $admin->commune)
            ->where('mairies.region', $admin->region)
            ->select('agents.*')
            ->distinct()
            ->get();

        $taxes = Taxe::join('mairies', 'taxes.mairie_ref', '=', 'mairies.mairie_ref')
            ->where('mairies.commune', $admin->commune)
            ->where('mairies.region', $admin->region)
            ->select('taxes.*')
            ->distinct()
            ->get();

        $secteurs = Secteur::join('mairies', 'secteurs.mairie_ref', '=', 'mairies.mairie_ref')
            ->where('mairies.commune', $admin->commune)
            ->where('mairies.region', $admin->region)
            ->select('secteurs.*')
            ->distinct()
            ->get();

        return view('mairie.agents.edit_programme_agent', compact('agent', 'agents', 'taxes', 'secteurs'));
    }

    public function updateProgramme(Request $request, string $id)
    {
        $request->validate([
            'agent_id' => 'required|exists:agents,id',
            'taxe_ids' => 'required|array',
            'taxe_ids.*' => 'exists:taxes,id',
            'secteur_id' => 'required|exists:secteurs,id',
        ]);

        $agent = Agent::findOrFail($id);

        // On stocke taxe_ids comme tableau JSON (champ taxe_id)
        $agent->taxe_id = $request->taxe_ids;

        // secteur_id est stocké en tableau avec 1 seul élément
        $agent->secteur_id = [$request->secteur_id];

        $agent->save();

        return redirect()->route('mairie.agents.programme_agent')->with('success', 'Programme de l\'agent mis à jour avec succès.');
    }

    public function destroyProgramme(string $id)
    {
        try {
            $agent = Agent::findOrFail($id);

            // On vide les taxes et secteur assignés à l'agent
            $agent->taxe_id = null;
            $agent->secteur_id = null;
            $agent->save();

            return response()->json([
                'success' => true,
                'message' => 'Programme supprimé avec succès.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression : '.$e->getMessage(),
            ], 500);
        }
    }

    public function destroy(string $id)
    {
        try {
            // Supprimer un agent de type Mairie/Finance/Financier
            $deleted = false;

            $mairie = Mairie::find($id);
            if ($mairie) {
                $mairie->delete();
                $deleted = true;
            }

            if (! $deleted) {
                $finance = Finance::find($id);
                if ($finance) {
                    $finance->delete();
                    $deleted = true;
                }
            }

            if (! $deleted) {
                $financier = Financier::find($id);
                if ($financier) {
                    $financier->delete();
                    $deleted = true;
                }
            }

            if ($deleted) {
                return response()->json(['success' => 'Agent supprimé avec succès.']);
            }

            return response()->json(['error' => 'Agent non trouvé.'], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors de la suppression : '.$e->getMessage()], 500);
        }
    }

    public function destroy_agent(string $id)
    {
        try {
            $agent = Agent::findOrFail($id);
            $agent->delete();

            return response()->json(['success' => 'Agent supprimé avec succès.']);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors de la suppression : '.$e->getMessage()], 500);
        }
    }

    public function get_list_mairie(Request $request)
    {
        try {
            if (! $request->ajax()) {
                return response()->json(['error' => 'Requête non autorisée.'], 403);
            }

            // Récupérer la mairie connectée
            $user = Auth::guard('mairie')->user() ?: Auth::guard('finance')->user();
            if (! $user || ! $user->mairie_ref) {
                return response()->json(['error' => 'Mairie non authentifiée.'], 401);
            }
            $mairie_ref = $user->mairie_ref;

            $mairieQuery = Mairie::where('mairie_ref', $mairie_ref)
                ->where('id', '!=', auth()->id()) // exclure la mairie connectée
                ->select([
                    'id',
                    'name',
                    'email',
                    'role',
                    'added_by',
                    'created_at',
                    \DB::raw("'mairies' as source")
                ]);
            $financesQuery = Finance::where('mairie_ref', $mairie_ref)
                ->select(['id', 'name', 'email', 'role', 'added_by', 'created_at', \DB::raw("'finances' as source")]);

            $financiersQuery = Financier::where('mairie_ref', $mairie_ref)
                ->select(['id', 'name', 'email', 'role', 'added_by', 'created_at', \DB::raw("'financiers' as source")]);

            $query = $mairieQuery->union($financesQuery)->union($financiersQuery);

            return DataTables::of($query)
                ->editColumn('role', function ($agent) {
                    if ($agent->source === 'financiers') {
                        return 'Responsable financier';
                    }
                    if ($agent->source === 'finances') {
                        return $agent->role === 'caissier' ? 'Caissier' : 'Agent financier';
                    }

                    return ucwords($agent->role);
                })
                ->editColumn('created_at', function ($agent) {
                    return $agent->created_at ? \Carbon\Carbon::parse($agent->created_at)->format('d/m/Y H:i') : 'N/A';
                })
                ->addColumn('action', function ($agent) {
                    $editUrl = route('mairie.agents.edit_personnel', $agent->id);
                    $deleteUrl = route('mairie.agents.destroy', $agent->id);

                    return '<div class="action-buttons">
                                <a href="'.$editUrl.'" style="background-color: #ffc107 !important;" class="btn-table-action edit btn-warning" title="Modifier"><i class="fa fa-edit"></i></a>
                                <button class="btn-table-action delete btn-danger" data-url="'.$deleteUrl.'" style="background-color: #dc3545 !important;" title="Supprimer"><i class="fa fa-trash"></i></button>
                            </div>';
                })
                ->rawColumns(['action'])
                ->make(true);

        } catch (\Exception $e) {
            \Log::error('Erreur DataTable agents mairie : '.$e->getMessage());

            return response()->json([
                'error' => 'Erreur serveur',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function get_list_agent(Request $request)
    {
        try {
            if (! $request->ajax()) {
                return response()->json(['error' => 'Requête non autorisée.'], 403);
            }

            $user = Auth::guard('mairie')->user() ?: Auth::guard('finance')->user();
            if (! $user || ! $user->mairie_ref) {
                return response()->json(['error' => 'Mairie non authentifiée.'], 401);
            }
            $mairie_ref = $user->mairie_ref;

            $query = Agent::where('mairie_ref', $mairie_ref)
                ->select(['id', 'name', 'email', 'type', 'added_by', 'created_at']);

            return DataTables::of($query)
                ->editColumn('type', function ($agent) {
                    return ucwords($agent->type);
                })
                ->editColumn('created_at', function ($agent) {
                    return $agent->created_at ? $agent->created_at->format('d/m/Y H:i') : 'N/A';
                })
                ->addColumn('action', function ($agent) {
                    $editUrl = route('mairie.agents.edit', $agent->id);
                    $deleteUrl = route('mairie.agents.destroy_agent', $agent->id);

                    return '<div class="action-buttons">
                                <a href="'.$editUrl.'" style="background-color: #ffc107 !important;" class="btn-table-action edit btn-warning" title="Modifier"><i class="fa fa-edit"></i></a>
                                <button class="btn-table-action delete btn-delete btn-danger" data-url="'.$deleteUrl.'" style="background-color: #dc3545 !important;" title="Supprimer"><i class="fa fa-trash"></i></button>
                            </div>';
                })
                ->rawColumns(['action'])
                ->make(true);

        } catch (\Exception $e) {
            \Log::error('Erreur lors de la récupération des agents pour DataTables : '.$e->getMessage());

            return response()->json(['error' => 'Une erreur interne est survenue.'], 500);
        }
    }

    public function get_communes(string $regionName): JsonResponse
    {
        $communes = Commune::where('region', $regionName)
            ->orderBy('nom', 'asc')
            ->get(['id', 'nom']);

        return response()->json($communes);
    }

    /**
     * Affiche la liste des agents en attente (n'ont pas encore défini leur mot de passe).
     */
    public function pending_agents(Request $request)
    {
        $user = Auth::guard('mairie')->user();
        if (! $user) {
            return redirect()->route('login.mairie');
        }
        $mairie_ref = $user->mairie_ref;
        $currentId  = $user->id;

        // Agents terrain sans mot de passe
        $agentsPending = Agent::where('mairie_ref', $mairie_ref)
            ->whereNull('password')
            ->get()
            ->map(fn ($a) => (object) [
                'id'         => $a->id,
                'name'       => $a->name,
                'email'      => $a->email,
                'phone'      => $a->telephone1,
                'role'       => $a->type ?? 'Agent terrain',
                'type_model' => 'agent',
                'created_at' => $a->created_at,
                'added_by'   => $a->added_by,
            ]);

        // Personnel mairie (hors l'admin connecté)
        $mairiePending = Mairie::where('mairie_ref', $mairie_ref)
            ->where('id', '!=', $currentId)
            ->where(function ($q) {
                $q->where('status', 'pending')->orWhereNull('password');
            })
            ->get()
            ->map(fn ($m) => (object) [
                'id'         => $m->id,
                'name'       => $m->name,
                'email'      => $m->email,
                'phone'      => $m->telephone1,
                'role'       => ucfirst($m->role ?? 'Mairie'),
                'type_model' => 'mairie',
                'created_at' => $m->created_at,
                'added_by'   => $m->added_by,
            ]);

        // Personnel Finance
        $financePending = Finance::where('mairie_ref', $mairie_ref)
            ->where(function ($q) {
                $q->where('status', 'pending')->orWhereNull('password');
            })
            ->get()
            ->map(fn ($f) => (object) [
                'id'         => $f->id,
                'name'       => $f->name,
                'email'      => $f->email,
                'phone'      => $f->telephone1,
                'role'       => $f->role === 'caissier' ? 'Caissier' : 'Agent financier',
                'type_model' => 'finance',
                'created_at' => $f->created_at,
                'added_by'   => $f->added_by,
            ]);

        // Personnel Financier (Responsable financier)
        $financierPending = Financier::where('mairie_ref', $mairie_ref)
            ->where(function ($q) {
                $q->where('status', 'pending')->orWhereNull('password');
            })
            ->get()
            ->map(fn ($fi) => (object) [
                'id'         => $fi->id,
                'name'       => $fi->name,
                'email'      => $fi->email,
                'phone'      => $fi->telephone1,
                'role'       => 'Responsable financier',
                'type_model' => 'financier',
                'created_at' => $fi->created_at,
                'added_by'   => $fi->added_by,
            ]);

        // Fusionner et trier par date de création décroissante
        $pendingAgents = collect()
            ->merge($agentsPending)
            ->merge($mairiePending)
            ->merge($financePending)
            ->merge($financierPending)
            ->sortByDesc('created_at')
            ->values();

        return view('mairie.agents.pending_agents', compact('pendingAgents'));
    }

    /**
     * Mettre à jour les informations d'un agent en attente via modal.
     */
    public function update_pending(Request $request, string $type, int $id)
    {
        $request->validate([
            'name'  => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:20',
        ]);

        try {
            switch ($type) {
                case 'agent':
                    $agent = Agent::findOrFail($id);
                    break;
                case 'mairie':
                    $agent = Mairie::findOrFail($id);
                    break;
                case 'finance':
                    $agent = Finance::findOrFail($id);
                    break;
                case 'financier':
                    $agent = Financier::findOrFail($id);
                    break;
                default:
                    return back()->with('error', "Type de personnel inconnu.");
            }

            $agent->update([
                'name'       => $request->name,
                'email'      => $request->email,
                'telephone1' => $request->phone,
            ]);

            return back()->with('success', "Informations de {$agent->name} mises à jour avec succès.");
        } catch (\Exception $e) {
            return back()->with('error', "Erreur lors de la mise à jour : {$e->getMessage()}");
        }
    }

    /**
     * Renvoyer l'email d'invitation à un agent en attente.
     */
    public function resend_invitation(Request $request, string $type, int $id)
    {
        try {
            $otp = random_int(100000, 999999);

            switch ($type) {
                case 'agent':
                    $agent = Agent::findOrFail($id);
                    $agent->update([
                        'otp_code'       => $otp,
                        'otp_expires_at' => now()->addHours(48),
                    ]);
                    $agent->notify(new AgentInvitationNotification((string) $otp));
                    break;

                case 'mairie':
                    $agent = Mairie::findOrFail($id);
                    $agent->update([
                        'otp_code'       => $otp,
                        'otp_expires_at' => now()->addHours(48),
                        'status'         => 'pending',
                    ]);
                    $agent->notify(new MairieAgentInvitationNotification((string) $otp));
                    break;

                case 'finance':
                    $agent = Finance::findOrFail($id);
                    $agent->update([
                        'otp_code'       => $otp,
                        'otp_expires_at' => now()->addHours(48),
                        'status'         => 'pending',
                    ]);
                    $agent->notify(new MairieAgentInvitationNotification((string) $otp));
                    break;

                case 'financier':
                    $agent = Financier::findOrFail($id);
                    $agent->update([
                        'otp_code'       => $otp,
                        'otp_expires_at' => now()->addHours(48),
                        'status'         => 'pending',
                    ]);
                    $agent->notify(new MairieAgentInvitationNotification((string) $otp));
                    break;

                default:
                    return back()->with('error', "Type d'agent invalide.");
            }

            return back()->with('success', "L'email d'invitation a été renvoyé à {$agent->name}.");
        } catch (\Exception $e) {
            return back()->with('error', "Erreur lors du renvoi : {$e->getMessage()}");
        }
    }
}
