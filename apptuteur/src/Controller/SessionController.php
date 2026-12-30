<?php

namespace App\Controller;

use App\Repository\ProfilRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class SessionController extends AbstractController
{
    #[Route('/session', name: 'app_session')]
    public function index(): Response
    {
        return $this->render('session/index.html.twig', [
            'controller_name' => 'SessionController',
        ]);
    }

    /**
     * Envoie les profils actifs par ordre alphabétique.
     *
     * Récupère les profils actifs afin de les transmettre à la vue demo/connexion
     * et laisser le choix à l'utilisateur.
     */
    #[Route('/demo/connexion', name: 'demo_connexion', methods: ['GET'])]
    public function connexion(ProfilRepository $repo): Response
    {
        $profils = $repo->findBy(['actif' => true],['pseudo' => 'ASC']);

        return $this->render('demo/connexion.html.twig', [
            'profils' => $profils,
        ]);
    }

    #[Route('/demo/connexion/{id<\d+>}', name: 'demo_choisir', methods: ['POST'])]
    public function choisir(int $id, Request $request, ProfilRepository $repo): Response
    {
        if (!$this->isCsrfTokenValid('demo_choisir', $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }

        $profil = $repo->find($id);
        if (!$profil || !$profil->isActif()) {
            throw $this->createNotFoundException('Profil introuvable');
        }

        $session = $request->getSession();
        $session->set('profil_id', $profil->getId());
        $session->set('profil_pseudo', $profil->getPseudo());

        $this->addFlash('success', 'Vous naviguez en tant que ' . $profil->getPseudo() . '.');

        return $this->redirectToRoute('profil_index');
    }

    /**
     * Déconnecte le profil courant en supprimant ses informations de la session.
     *
     * Vérifie d'abord la validité du jeton CSRF soumis via le formulaire POST,
     * nettoie les clés 'profil_id' et 'profil_pseudo' de la session, affiche un
     * message flash de confirmation puis redirige vers la liste des profils.
     *
    **/
    #[Route('/demo/deconnexion', name: 'demo_deconnexion', methods: ['POST'])]
    public function deconnexion(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('demo_deconnexion', $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }

        $session = $request->getSession();
        $session->remove('profil_id');
        $session->remove('profil_pseudo');

        $this->addFlash('success', 'Vous êtes déconnecté.');
        
        return $this->redirectToRoute('profil_index');
    }
}
