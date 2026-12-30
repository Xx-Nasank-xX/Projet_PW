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
