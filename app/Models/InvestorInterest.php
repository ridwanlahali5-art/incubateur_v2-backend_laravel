<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvestorInterest extends Model
{
    use HasFactory;

    protected $fillable = [
        'investor_id',
        'project_id',
        'status',
        'message'
    ];

    // Relation vers l'investisseur
    public function investor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'investor_id');
    }

    // Relation vers le projet
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}