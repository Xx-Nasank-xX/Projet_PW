<?php

namespace App\Controller;
use App\Entity\Coeur;
use App\Entity\Profil;
use App\Repository\CoeurRepository;
use App\Repository\ProfilRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class StatistiqueController extends AbstractController
{
    #[Route('/statistique', name: 'app_statistique')]
    public function index(): Response
    {
        return $this->render('statistique/index.html.twig', [
            'controller_name' => 'StatistiqueController',
        ]);
    }
    
    /**
     * Gère la récupération et l'affichage des statistiques de la plateforme (profils actifs, cœurs envoyés, répartition par ville et profils les plus aimés).
     *
     * Récupère les différentes données depuis les repositories :
     * - compte le nombre de profils actifs et le nombre total de cœurs en base ;
     * - récupère le nombre de personnes par ville grâce à la méthode compterParVille() ;
     * - récupère le pseudo et le nombre de cœurs reçus par les profils les plus aimés grâce à la méthode lesPlusAimes().
     *
     * Affiche enfin la vue statistique/stats.html.twig avec l'ensemble des informations récupérées.
     */
    #[Route('/statistiques', name: 'stats_index', methods: ['GET'])]
    public function show(ProfilRepository $profilRepo, Request $request, CoeurRepository $coeurRepo ): Response
    {   

        $nbActifsProfils = $profilRepo->count(['actif' => true]);
        $nbActifsCoeurs = $coeurRepo->count();

        $personneVille = $profilRepo->compterParVille();
        $personneAimes = $coeurRepo->lesPlusAimes();

        return $this->render('statistique/stats.html.twig', [
            'totalActifs' => $nbActifsProfils,
            'totalCoeurs' => $nbActifsCoeurs,
            'personneVille' => $personneVille,
            'personneAimes' => $personneAimes,
        ]);
    }
}
