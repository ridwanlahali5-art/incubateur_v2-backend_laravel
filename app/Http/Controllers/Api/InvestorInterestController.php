<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\InvestorInterest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InvestorInterestController extends Controller
{
    /**
     * 🤝 1. MANIFESTER SON INTÉRÊT (Réservé à l'Investisseur)
     * POST /api/projects/{project}/interest
     */
    public function expressInterest(Request $request, Project $project)
    {
        // Sécurité : Seul un investisseur peut manifester son intérêt
        if ($request->user()->role !== 'investisseur') {
            return response()->json(['message' => 'Seuls les investisseurs peuvent manifester leur intérêt.'], 403);
        }

        // Sécurité : Le projet doit être approuvé
        if ($project->status !== 'approved') {
            return response()->json(['message' => 'Ce projet n\'est pas accessible.'], 404);
        }

        $request->validate([
            'message' => 'nullable|string|max:1000',
        ]);

        // Éviter les doublons
        $existing = InvestorInterest::where('investor_id', Auth::id())
            ->where('project_id', $project->id)
            ->first();

        if ($existing) {
            return response()->json(['message' => 'Vous avez déjà manifesté votre intérêt pour ce projet.'], 400);
        }

        $interest = InvestorInterest::create([
            'investor_id' => Auth::id(),
            'project_id' => $project->id,
            'message' => $request->message,
            'status' => 'pending', // En attente de l'approbation du porteur
        ]);

        return response()->json([
            'message' => 'Votre demande de mise en relation a été envoyée au porteur de projet.',
            'interest' => $interest
        ], 201);
    }

    /**
     * 📥 2. VOIR LES DEMANDES REÇUES (Réservé au Porteur)
     * GET /api/porteur/interests
     */
    public function listIncomingRequests(Request $request)
    {
        if ($request->user()->role !== 'porteur') {
            return response()->json(['message' => 'Action non autorisée.'], 403);
        }

        // Récupérer les demandes associées aux projets appartenant au porteur connecté
        $interests = InvestorInterest::whereHas('project', function ($query) {
            $query->where('user_id', Auth::id());
        })
        ->with(['investor', 'project'])
        ->latest()
        ->get();

        return response()->json($interests);
    }

    /**
     * ⚖️ 3. ACCEPTER OU REFUSER UNE DEMANDE (Réservé au Porteur du projet)
     * PATCH /api/interests/{interest}/respond
     */
    public function respondToRequest(Request $request, InvestorInterest $interest)
    {
        $request->validate([
            'status' => 'required|in:accepted,declined',
        ]);

        // Sécurité : Est-ce que l'utilisateur connecté est bien le propriétaire du projet lié ?
        $project = $interest->project;
        if ($request->user()->id !== $project->user_id) {
            return response()->json(['message' => 'Action non autorisée.'], 403);
        }

        $interest->update([
            'status' => $request->status
        ]);

        $statusText = $request->status === 'accepted' ? 'acceptée' : 'déclinée';

        return response()->json([
            'message' => "La mise en relation a été {$statusText}.",
            'interest' => $interest
        ]);
    }
}