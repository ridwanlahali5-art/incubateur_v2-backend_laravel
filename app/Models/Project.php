<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'slug',
        'summary',
        'full_description',
        'budget_required',
        'location',
        'status',
        'skills_needed'
    ];

    // Cast automatique du champ JSON des compétences en tableau PHP
    protected $casts = [
        'skills_needed' => 'array',
        'budget_required' => 'decimal:2'
    ];

    // Génération automatique du slug avant la création en base de données
    protected static function boot()
    {
        parent::boot();
        static::creating(function ($project) {
            $project->slug = Str::slug($project->title) . '-' . uniqid();
        });
    }

    // Relation : Un projet appartient à un Porteur (User)
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Relation : Un projet peut recevoir plusieurs manifestations d'intérêt
    public function interests(): HasMany
    {
        return $this->hasMany(InvestorInterest::class);
    }
}