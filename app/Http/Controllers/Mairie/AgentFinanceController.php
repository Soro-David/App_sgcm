<?php

namespace App\Http\Controllers\Mairie;

use App\Http\Controllers\Controller;
use App\Models\Finance;
use App\Models\Financier;
use App\Models\Mairie;
use App\Notifications\MairieAgentInvitationNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class AgentFinanceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('mairie.finance.list_agent');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function list_agent(Request $request)
    {
        return view('mairie.finance.list_agent');
    }

    public function create(Request $request)
    {
        $mairie = Auth::guard('mairie')->user();

        if (! $mairie) {
            return redirect()->route('login.mairie')
                ->with('error', 'Vous devez être connecté pour ajouter un agent.');
        }

        return view('mairie.finance.add_agent', compact('mairie'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'genre' => 'required|in:masculin,féminin',
            'date_naissance' => 'required|date_format:Y-m-d|before:-16 years|after:1900-01-01',
            'type_piece' => 'nullable|string|max:50',
            'numero_piece' => 'nullable|string|max:100',
            'type_agent' => 'required|string|max:50',
            'adresse' => 'required|string|max:255',
            'matricule' => 'nullable|string|max:100',
            'filiation' => 'nullable|string|max:255',
            'nom_urgence' => 'required|string|max:200',
            'telephone1' => 'required|string|max:20',
            'telephone2' => 'nullable|string|max:20',
            'email' => [
                'required',
                'email',
                'max:255',
                function ($attribute, $value, $fail) {
                    $existsInFinance = Finance::where('email', $value)->exists();
                    $existsInFinancier = Financier::where('email', $value)->exists();
                    if ($existsInFinance || $existsInFinancier) {
                        $fail('Cette adresse e-mail est déjà utilisée.');
                    }
                },
            ],
            'mairie_ref' => 'required|exists:mairies,mairie_ref',
        ], [
            'date_naissance.before' => "il Doit avoir au moins 16 ans",
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $mairie = Mairie::where('mairie_ref', $request->mairie_ref)->first();
        if (! $mairie) {
            return redirect()->back()->withInput()->with('error', 'Mairie introuvable.');
        }

        $otp = random_int(100000, 999999);

        $currentUser = Auth::guard('mairie')->user() ?? Auth::guard('finance')->user();
        $added_by = $currentUser->name.' ('.($currentUser->role ?? 'admin').')';

        try {
            if ($request->type_agent === 'responsable_financier') {
                $agent = Financier::create([
                    'name' => $request->name,
                    'genre' => $request->genre,
                    'date_naissance' => $request->date_naissance,
                    'type_piece' => $request->type_piece,
                    'numero_piece' => $request->numero_piece,
                    'role' => 'financiers',
                    'adresse' => $request->adresse,
                    'telephone1' => $request->telephone1,
                    'telephone2' => $request->telephone2,
                    'email' => $request->email,
                    'otp_code' => $otp,
                    'otp_expires_at' => now()->addHours(48),
                    'mairie_ref' => $request->mairie_ref,
                    'region' => $mairie->region,
                    'commune' => $mairie->commune,
                    'status' => 'pending',
                    'added_by' => $added_by,
                    'matricule' => $request->matricule,
                    'filiation' => $request->filiation,
                    'nom_urgence' => $request->nom_urgence,
                ]);
            } else {
                $agent = Finance::create([
                    'name' => $request->name,
                    'genre' => $request->genre,
                    'date_naissance' => $request->date_naissance,
                    'type_piece' => $request->type_piece,
                    'numero_piece' => $request->numero_piece,
                    'role' => $request->type_agent,
                    'adresse' => $request->adresse,
                    'telephone1' => $request->telephone1,
                    'telephone2' => $request->telephone2,
                    'email' => $request->email,
                    'otp_code' => $otp,
                    'otp_expires_at' => now()->addHours(48),
                    'mairie_ref' => $request->mairie_ref,
                    'region' => $mairie->region,
                    'commune' => $mairie->commune,
                    'status' => 'pending',
                    'added_by' => $added_by,
                    'matricule' => $request->matricule,
                    'filiation' => $request->filiation,
                    'nom_urgence' => $request->nom_urgence,
                ]);
            }

            // Utiliser la notification appropriée qui pointe vers le formulaire de finalisation finance
            $agent->notify(new MairieAgentInvitationNotification($otp));

            return redirect()->route('mairie.finance.index')
                ->with('success', "L'agent de finance a été ajouté. Un e-mail d'invitation a été envoyé.");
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

    public function get_list(Request $request)
    {
        try {
            if (! $request->ajax()) {
                return response()->json(['error' => 'Requête non autorisée.'], 403);
            }

            $current_user = Auth::guard('mairie')->user() ?? Auth::guard('finance')->user();
            $mairie_ref = $current_user->mairie_ref;
            $currentUserId = $current_user->id;

            if (! $mairie_ref) {
                return response()->json(['error' => 'Mairie non authentifiée.'], 401);
            }

            $financeQuery = Finance::where('mairie_ref', $mairie_ref)
                ->select(['id', 'name', 'email', 'role', 'added_by', 'created_at', \DB::raw("'finance' as source_table")]);


            $financierQuery = Financier::where('mairie_ref', $mairie_ref)
                ->where('id', '!=', $currentUserId)
                ->select(   [
                    'id',
                    'name',
                    'email',
                    'role',
                    'added_by',
                    'created_at',
                    DB::raw("'financier' as source_table")
                ]);

            $query = $financeQuery->union($financierQuery);

            return DataTables::of($query)
                ->addColumn('type', function ($agent) {
                    if ($agent->source_table === 'financier') {
                        return 'Responsable Financier';
                    }

                    return $agent->role === 'caissier' ? 'Caissier' : 'Agent Financier';
                })
                ->editColumn('created_at', function ($agent) {
                    return $agent->created_at ? \Carbon\Carbon::parse($agent->created_at)->format('d/m/Y H:i') : 'N/A';
                })
                ->addColumn('action', function ($agent) {
                    $editUrl = route('mairie.finance.edit', ['source' => $agent->source_table, 'id' => $agent->id]);
                    $deleteUrl = route('mairie.finance.destroy', ['source' => $agent->source_table, 'id' => $agent->id]);

                    return '<a href="'.$editUrl.'" class="btn btn-warning btn-sm" title="Modifier"><i class="fa fa-edit"></i></a> '.
                           '<button class="btn btn-danger btn-sm btn-delete" data-url="'.$deleteUrl.'" title="Supprimer"><i class="fa fa-trash"></i></button>';
                })
                ->rawColumns(['action'])
                ->make(true);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des agents finance pour DataTables : '.$e->getMessage());

            return response()->json(['error' => 'Une erreur interne est survenue : '.$e->getMessage()], 500);
        }
    }

    public function edit($source, $id)
    {
        $agent = $source === 'financier' ? Financier::find($id) : Finance::find($id);

        if (! $agent) {
            return redirect()->back()->with('error', 'Agent introuvable.');
        }

        $mairie = Auth::guard('mairie')->user() ?? Auth::guard('finance')->user();

        return view('mairie.finance.edit_agent', compact('agent', 'source', 'mairie'));
    }

    public function update(Request $request, $source, $id)
    {
        $agent = $source === 'financier' ? Financier::find($id) : Finance::find($id);

        if (! $agent) {
            return redirect()->back()->with('error', 'Agent introuvable.');
        }

        $validator = Validator::make($request->all(), [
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
            'email' => [
                'required',
                'email',
                'max:255',
                function ($attribute, $value, $fail) use ($agent, $source) {
                    $existsInFinance = Finance::where('email', $value)->where('id', '!=', $source === 'finance' ? $agent->id : 0)->exists();
                    $existsInFinancier = Financier::where('email', $value)->where('id', '!=', $source === 'financier' ? $agent->id : 0)->exists();
                    if ($existsInFinance || $existsInFinancier) {
                        $fail('Cette adresse e-mail est déjà utilisée.');
                    }
                },
            ],
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        try {
            $data = [
                'name' => $request->name,
                'genre' => $request->genre,
                'date_naissance' => $request->date_naissance,
                'type_piece' => $request->type_piece,
                'numero_piece' => $request->numero_piece,
                'adresse' => $request->adresse,
                'telephone1' => $request->telephone1,
                'telephone2' => $request->telephone2,
                'email' => $request->email,
                'matricule' => $request->matricule,
                'filiation' => $request->filiation,
                'nom_urgence' => $request->nom_urgence,
            ];

            if ($source === 'finance') {
                $data['role'] = $request->type_agent;
            }

            $agent->update($data);

            return redirect()->route('mairie.finance.index')
                ->with('success', "L'agent a été mis à jour avec succès.");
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

    public function destroy($source, $id)
    {
        try {
            $agent = $source === 'financier' ? Financier::find($id) : Finance::find($id);

            if (! $agent) {
                return response()->json(['error' => 'Agent introuvable.'], 404);
            }

            $agent->delete();

            return response()->json(['success' => 'Agent supprimé avec succès.']);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors de la suppression : '.$e->getMessage()], 500);
        }
    }
}
