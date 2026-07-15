<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Http\Resources\ProjectResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProjectController extends Controller
{
    /**
     * 🔍 1. LISTE DES PROJETS (Pour le Feed de l'Investisseur)
     * Filtres disponibles : recherche par titre, budget max, localisation et compétences.
     */
    public function index(Request $request)
    {
        // On ne liste que les projets validés par l'Admin
        $query = Project::where('status', 'approved')->with('owner');

        // Filtre : Recherche textuelle (Titre)
        if ($request->has('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        // Filtre : Budget maximum recherché
        if ($request->has('budget_max')) {
            $query->where('budget_required', '<=', $request->budget_max);
        }

        // Filtre : Localisation
        if ($request->has('location')) {
            $query->where('location', 'like', '%' . $request->location . '%');
        }

        // Filtre : Compétences recherchées (Recherche dans le tableau JSON)
        if ($request->has('skill')) {
            $query->whereJsonContains('skills_needed', $request->skill);
        }

        $projects = $query->latest()->paginate(10);

        return ProjectResource::collection($projects);
    }

    /**
     * 📝 2. CRÉATION D'UN PROJET (Réservé au Porteur)
     */
    public function store(Request $request)
    {
        // Double sécurité : On vérifie que c'est bien un porteur qui crée le projet
        if ($request->user()->role !== 'porteur') {
            return response()->json(['message' => 'Seuls les porteurs de projet peuvent effectuer cette action.'], 403);
        }

        $fields = $request->validate([
            'title' => 'required|string|max:255',
            'summary' => 'required|string|max:500', // Description publique limitée
            'full_description' => 'required|string', // Description secrète
            'budget_required' => 'required|numeric|min:0',
            'location' => 'required|string|max:255',
            'skills_needed' => 'nullable|array', // Reçu sous forme de tableau JSON
        ]);

        // Ajout de l'ID du porteur connecté
        $fields['user_id'] = Auth::id();
        $fields['status'] = 'pending'; // Passe par la case modération Admin par défaut

        $project = Project::create($fields);

        return response()->json([
            'message' => 'Projet soumis avec succès. En attente de validation par l\'administrateur.',
            'project' => new ProjectResource($project)
        ], 201);
    }

    /**
     * 👁️ 3. FICHE DÉTAILLÉE D'UN PROJET
     * La logique de restriction "full_description" est automatiquement gérée par notre Ressource !
     */
    public function show(Project $project)
    {
        // On charge la relation du propriétaire pour éviter le problème de requêtes N+1
        $project->load('owner');
        
        return new ProjectResource($project);
    }

    /**
     * 🔄 4. MISE À JOUR (Réservé au propriétaire du projet)
     */
    public function update(Request $request, Project $project)
    {
        // Sécurité : Seul le propriétaire (le porteur initial) peut modifier son projet
        if ($request->user()->id !== $project->user_id) {
            return response()->json(['message' => 'Action non autorisée.'], 403);
        }

        $fields = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'summary' => 'sometimes|required|string|max:500',
            'full_description' => 'sometimes|required|string',
            'budget_required' => 'sometimes|required|numeric|min:0',
            'location' => 'sometimes|required|string|max:255',
            'skills_needed' => 'nullable|array',
        ]);

        // Si des modifications sont apportées, on peut repasser le statut en 'pending'
        // pour obliger une nouvelle validation de la part de l'Admin
        $fields['status'] = 'pending';

        $project->update($fields);

        return response()->json([
            'message' => 'Projet mis à jour avec succès et renvoyé pour modération.',
            'project' => new ProjectResource($project)
        ]);
    }

    /**
     * ❌ 5. SUPPRESSION (Réservé au propriétaire)
     */
    public function destroy(Request $request, Project $project)
    {
        if ($request->user()->id !== $project->user_id) {
            return response()->json(['message' => 'Action non autorisée.'], 403);
        }

        $project->delete();

        return response()->json(['message' => 'Projet supprimé définitivement.']);
    }
}