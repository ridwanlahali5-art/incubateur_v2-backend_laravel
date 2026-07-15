<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Models\InvestorInterest;

class ProjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        
        // Par défaut, on cache la description secrète
        $showFullDescription = false;

        if ($user) {
            // 1. Si l'utilisateur est l'administrateur de la plateforme
            if ($user->role === 'admin') {
                $showFullDescription = true;
            }
            // 2. Si l'utilisateur est le créateur (porteur) de ce projet
            elseif ($user->id === $this->user_id) {
                $showFullDescription = true;
            }
            // 3. Si l'utilisateur est un investisseur dont l'intérêt a été ACCEPTÉ par le porteur
            elseif ($user->role === 'investisseur') {
                $hasApprovedInterest = InvestorInterest::where('investor_id', $user->id)
                    ->where('project_id', $this->id)
                    ->where('status', 'accepted')
                    ->exists();

                if ($hasApprovedInterest) {
                    $showFullDescription = true;
                }
            }
        }

        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'summary' => $this->summary,
            
            // Champ secret inclus uniquement si les conditions de sécurité sont remplies
            'full_description' => $this->when($showFullDescription, $this->full_description),
            'has_full_access' => $showFullDescription, // Flag utile pour le Frontend (Next.js)
            
            'budget_required' => $this->budget_required,
            'location' => $this->location,
            'status' => $this->status,
            'skills_needed' => $this->skills_needed,
            'owner' => [
                'name' => $this->owner->name,
                'company' => $this->owner->company,
            ],
            'created_at' => $this->created_at->toDateTimeString(),
        ];
    }
}
