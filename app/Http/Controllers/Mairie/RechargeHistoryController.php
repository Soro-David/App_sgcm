<?php

namespace App\Http\Controllers\Mairie;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\HistoriqueRecharge;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class RechargeHistoryController extends Controller
{
    /**
     * Affiche l'historique global des rechargements pour une mairie.
     */
    public function index()
    {
        $user = Auth::guard('mairie')->user() 
                ?? Auth::guard('finance')->user() 
                ?? Auth::guard('financier')->user();

        if (!$user) {
            abort(403, 'Accès non autorisé.');
        }

        $mairie_ref = $user->mairie_ref;

        // Récupérer tous les agents de cette mairie pour le filtre
        $agents = Agent::where('mairie_ref', $mairie_ref)
                    ->orderBy('name')
                    ->get();

        return view('mairie.recharge.history', compact('agents'));
    }

    /**
     * Source de données pour DataTables.
     */
    public function getList(Request $request)
    {
        $user = Auth::guard('mairie')->user() 
                ?? Auth::guard('finance')->user() 
                ?? Auth::guard('financier')->user();
        
        $mairie_ref = $user->mairie_ref;

        $query = HistoriqueRecharge::whereHas('commercant', function($q) use ($mairie_ref) {
            $q->where('mairie_ref', $mairie_ref);
        })->with(['commercant', 'agent']);

        // Filtres
        if ($request->agent_id) {
            $query->where('agent_id', $request->agent_id);
        }

        if ($request->date_start) {
            $query->whereDate('created_at', '>=', $request->date_start);
        }

        if ($request->date_end) {
            $query->whereDate('created_at', '<=', $request->date_end);
        }

        // Recherche par contribuable ou référence
        if ($request->search_query) {
            $search = $request->search_query;
            $query->where(function($q) use ($search) {
                $q->where('reference', 'like', "%$search%")
                  ->orWhereHas('commercant', function($cq) use ($search) {
                      $cq->where('nom', 'like', "%$search%")
                         ->orWhere('num_commerce', 'like', "%$search%");
                  });
            });
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->editColumn('created_at', function($row) {
                return $row->created_at->format('d/m/Y H:i');
            })
            ->editColumn('montant', function($row) {
                return '<span class="fw-bold text-success">' . number_format($row->montant, 0, ',', ' ') . ' FCFA</span>';
            })
            ->addColumn('agent_name', function($row) {
                return $row->agent ? $row->agent->name : '<span class="text-muted">Système</span>';
            })
            ->addColumn('commercant_name', function($row) {
                return $row->commercant ? $row->commercant->nom : 'N/A';
            })
            ->addColumn('num_commerce', function($row) {
                return $row->commercant ? '<span class="badge bg-light text-dark border">' . $row->commercant->num_commerce . '</span>' : 'N/A';
            })
            ->rawColumns(['montant', 'agent_name', 'num_commerce'])
            ->make(true);
    }
}