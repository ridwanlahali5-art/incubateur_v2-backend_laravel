<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\User;
use App\Http\Resources\ProjectResource;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    /**
     * 📊 1. TABLEAU DE BORD (Statistiques globales)
     */
    public function dashboardStats()
    {
        return response()->json([
            'stats' => [
                'total_users' => User::count(),
                'total_porteurs' => User::where('role', 'porteur')->count(),
                'total_investisseurs' => User::where('role', 'investisseur')->count(),
                'total_projects' => Project::count(),
                'projects_pending' => Project::where('status', 'pending')->count(),
                'projects_approved' => Project::where('status', 'approved')->count(),
                'projects_rejected' => Project::where('status', 'rejected')->count(),
            ]
        ]);
    }

    /**
     * 📑 2. LISTE DES PROJETS EN ATTENTE DE VALIDATION
     */
    public function pendingProjects()
    {
        $projects = Project::where('status', 'pending')->with('owner')->latest()->get();
        
        return ProjectResource::collection($projects);
    }

    /**
     * ⚖️ 3. MODÉRATION D'UN PROJET (Validation ou Rejet)
     */
    public function moderateProject(Request $request, Project $project)
    {
        $request->validate([
            'status' => 'required|in:approved,rejected',
        ]);

        $project->update([
            'status' => $request->status
        ]);

        $statusText = $request->status === 'approved' ? 'approuvé' : 'rejeté';

        return response()->json([
            'message' => "Le projet a été {$statusText} avec succès.",
            'project' => new ProjectResource($project)
        ]);
    }

    /**
     * 👥 4. MODÉRATION D'UN UTILISATEUR (Optionnel - pour valider un investisseur par exemple)
     */
    public function moderateUser(Request $request, User $user)
    {
        $request->validate([
            'status' => 'required|in:approved,rejected',
        ]);

        $user->update([
            'status' => $request->status
        ]);

        $statusText = $request->status === 'approved' ? 'approuvé' : 'suspendu';

        return response()->json([
            'message' => "Le profil de l'utilisateur a été {$statusText} avec succès."
        ]);
    }
}