<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistoriqueRecharge extends Model
{
    use HasFactory;

    protected $fillable = [
        'commercant_id',
        'agent_id',
        'montant',
        'reference',
        'mode_paiement',
        'statut',
    ];

    public function commercant()
    {
        return $this->belongsTo(Commercant::class);
    }

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }
}
