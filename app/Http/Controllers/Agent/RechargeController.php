<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\Commercant;
use App\Models\Solde;
use App\Models\HistoriqueRecharge;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RechargeController extends Controller
{
    /**
     * Affiche la page d'identification du contribuable (Scan/Manuel).
     */
    public function index()
    {
        return view('agent.recharge.index');
    }

    /**
     * Recherche un contribuable par son numéro de commerce.
     */
    public function search(Request $request)
    {
        $request->validate([
            'num_commerce' => 'required|string',
        ]);

        $commercant = Commercant::where('num_commerce', $request->num_commerce)
            ->where('mairie_ref', Auth::guard('agent')->user()->mairie_ref)
            ->first();

        if (!$commercant) {
            return back()->with('error', 'Contribuable non trouvé pour ce numéro de commerce.');
        }

        return redirect()->route('agent.recharge.create', $commercant->id);
    }

    /**
     * Formulaire de saisie du montant de recharge.
     */
    public function create(Commercant $commercant)
    {
        // On s'assure que le contribuable appartient à la même mairie que l'agent
        if ($commercant->mairie_ref !== Auth::guard('agent')->user()->mairie_ref) {
            abort(403, 'Action non autorisée.');
        }

        $solde = Solde::firstOrCreate(
            ['commercant_id' => $commercant->id],
            ['montant' => 0]
        );

        return view('agent.recharge.create', compact('commercant', 'solde'));
    }

    /**
     * Enregistre le rechargement.
     */
    public function store(Request $request, Commercant $commercant)
    {
        $request->validate([
            'montant' => 'required|numeric|min:100',
            'mode_paiement' => 'required|string|in:Espèces,Chèque,Virement,Mobile Money',
        ]);

        if ($commercant->mairie_ref !== Auth::guard('agent')->user()->mairie_ref) {
            abort(403, 'Action non autorisée.');
        }

        try {
            DB::transaction(function () use ($request, $commercant) {
                // Mise à jour ou création du solde
                $solde = Solde::firstOrCreate(
                    ['commercant_id' => $commercant->id],
                    ['montant' => 0]
                );

                $solde->increment('montant', $request->montant);

                // Enregistrement dans l'historique
                HistoriqueRecharge::create([
                    'commercant_id' => $commercant->id,
                    'agent_id' => Auth::guard('agent')->id(),
                    'montant' => $request->montant,
                    'reference' => 'RECH-' . Str::upper(Str::random(10)),
                    'mode_paiement' => $request->mode_paiement,
                    'statut' => 'réussi'
                ]);

                // On enregistre également comme un encaissement pour le suivi de la dette de l'agent
                \App\Models\Encaissement::create([
                    'montant_percu' => $request->montant,
                    'agent_id' => Auth::guard('agent')->id(),
                    'mairie_ref' => Auth::guard('agent')->user()->mairie_ref,
                    'taxe_id' => null, // Le rechargement n'est pas lié à une taxe spécifique
                    'num_commerce' => $commercant->num_commerce,
                    'statut' => 'non versé',
                ]);
            });

            return redirect()->route('agent.recharge.index')->with('success', 'Le compte de ' . $commercant->nom . ' a été rechargé de ' . number_format($request->montant, 0, ',', ' ') . ' FCFA avec succès.');

        } catch (\Exception $e) {
            return back()->with('error', 'Une erreur est survenue lors du rechargement : ' . $e->getMessage());
        }
    }
}
