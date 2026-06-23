<?php

namespace App\Http\Controllers\Commercant;

use App\Http\Controllers\Controller;
use App\Models\PaiementTaxe;
use App\Models\Solde;
use App\Models\HistoriqueRecharge;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Services\PaymentService;

class RechargeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $commercant = auth()->guard('commercant')->user();

        // On récupère le solde. Si inexistant on le crée à 0
        $solde = Solde::firstOrCreate(
            ['commercant_id' => $commercant->id],
            ['montant' => 0]
        );

        // Récupérer les 10 dernières recharges
        $recharges = HistoriqueRecharge::where('commercant_id', $commercant->id)
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        return view('commercant.recharge.index', compact('solde', 'recharges'));
    }

    /**
     * Initialise la recharge et redirige vers la sélection de l'opérateur.
     */
    public function initialiser(Request $request)
    {
        $request->validate([
            'montant' => 'required|numeric|min:100',
        ]);

        // On stocke le montant en session pour le récupérer plus tard
        session(['recharge_montant' => $request->montant]);

        return redirect()->route('commercant.recharge.selection_operateur');
    }

    /**
     * Affiche la page de sélection de l'opérateur de paiement.
     */
    public function selectionOperateur()
    {
        $montant = session('recharge_montant');

        if (!$montant) {
            return redirect()->route('commercant.recharge.index')->with('error', 'Veuillez saisir un montant.');
        }

        return view('commercant.recharge.selection', compact('montant'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, PaymentService $paymentService)
    {
        $request->validate([
            'montant' => 'required|numeric|min:100',
            'operateur' => 'required|string|in:wave,mtn,orange,moov'
        ]);

        if ($request->operateur === 'wave') {
            $successUrl = route('commercant.recharge.wave_success', [
                'montant' => $request->montant
            ]);
            $errorUrl = route('commercant.recharge.index');

            $waveData = $paymentService->processWavePayment($request->montant, 'XOF', $successUrl, $errorUrl);

            // Wave renvoie wave_launch_url
            if ($waveData && isset($waveData['wave_launch_url'])) {
                session()->forget('recharge_montant'); // Optionally wait until success to clear
                return redirect($waveData['wave_launch_url']);
            } elseif ($waveData && isset($waveData['checkout_url'])) {
                session()->forget('recharge_montant'); 
                return redirect($waveData['checkout_url']);
            }

            return redirect()->route('commercant.recharge.index')->with('error', 'Erreur lors de l\'initialisation du paiement Wave.');
        }

        // Logic process for non-wave operators
        return $this->validerRechargeDirectDb($request->montant, $request->operateur);
    }

    public function rechargeWaveSuccess(Request $request)
    {
        $request->validate([
            'montant' => 'required|numeric|min:100',
        ]);

        return $this->validerRechargeDirectDb($request->montant, 'wave');
    }

    private function validerRechargeDirectDb($montant, $operateur)
    {
        $commercant = auth()->guard('commercant')->user();

        // On récupère ou crée le solde
        $solde = Solde::firstOrCreate(
            ['commercant_id' => $commercant->id],
            ['montant' => 0]
        );

        $solde->increment('montant', $montant);
        $nomOperateur = strtolower($operateur) === 'mtn' ? 'MTN' : ucfirst($operateur);

        HistoriqueRecharge::create([
            'commercant_id' => $commercant->id,
            'montant' => $montant,
            'reference' => 'RECH-' . Str::upper(Str::random(10)),
            'mode_paiement' => $nomOperateur,
            'statut' => 'réussi'
        ]);

        session()->forget('recharge_montant');
        return redirect()->route('commercant.recharge.index')->with('success', 'Votre compte a été rechargé de '.number_format($montant, 0, ',', ' ').' FCFA via '.$nomOperateur.' avec succès.');
    }
}
