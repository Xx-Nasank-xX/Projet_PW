<?php

namespace App\Controller;

use App\Entity\Coeur;
use App\Entity\Profil;
use App\Repository\CoeurRepository;
use App\Repository\ProfilRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CoeurController extends AbstractController
{
    #[Route('/coeur', name: 'app_coeur')]
    public function index(): Response
    {
        return $this->render('coeur/index.html.twig', [
            'controller_name' => 'CoeurController',
        ]);
    }

    private function profilCourant(Request $request, ProfilRepository $repo): ?Profil
    {
        $id = $request->getSession()->get('profil_id');
        $profil = $id ? $repo->find($id) : null;

        return ($profil && $profil->isActif()) ? $profil : null;
    }

    /**
     * Envoie un cœur au profil choisi par l'utilisateur.
     *
     * Vérifie d'abord la validité du jeton CSRF soumis via le formulaire POST,
     * récupère les informations du profil choisi et vérifie son existence ainsi que
     * son statut actif. Vérifie ensuite le profil courant de l'utilisateur (sinon
     * redirige vers la page de connexion).
     *
     * Plusieurs cas sont traités :
     * - Si l'utilisateur s'envoie un cœur à lui-même : affiche un message d'erreur et redirige vers sa fiche profil.
     * - Si l'utilisateur a déjà envoyé un cœur à ce profil : affiche un message d'erreur et redirige vers la fiche du profil.
     * - Sinon : crée un nouveau cœur, l'enregistre en base de données, affiche un message de succès ou d'annonce de match selon la réciprocité, puis redirige vers la fiche du profil.
     */
    #[Route('/profils/{id<\d+>}/coeur', name: 'coeur_envoyer', methods: ['POST'])]
    public function envoyer(int $id, Request $request, ProfilRepository $repo, CoeurRepository $coeurRepo, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('coeur_envoyer_'. $id ,$request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }

        $cible = $repo->find($id);

        if (!$cible || !$cible->isActif()) {
            throw $this->createNotFoundException('Profil introuvable');
        }

        $profil = $this->profilCourant($request,$repo);

        if(!$profil){
            $this->addFlash('echec', ' Choisissez d abord un profil.');
            return $this->redirectToRoute('demo_connexion');
        }

        if($profil->getId() === $cible->getId()){
            $this->addFlash('echec', 'On ne peut pas s envoyer un coeur a soi-même.');
            return $this->redirectToRoute('profil_show' , ['id' => $cible->getId()]);
        }

        if($coeurRepo->findOneBy(['emetteur' => $profil, 'destinataire' => $cible])){
            $this->addFlash('echec', 'On peut envoyer que un coeur à la même personne.');
            return $this->redirectToRoute('profil_show' , ['id' => $cible->getId()]);
        }else{
            $coeur = new Coeur();
            $coeur->setEmetteur($profil);
            $coeur->setDestinataire($cible);
            $em->persist($coeur);
            $em->flush();

            if($coeurRepo->findOneBy(['emetteur' => $cible, 'destinataire' => $profil])){
                $this->addFlash('success', 'C est un match avec ' . $cible->getPseudo()  . '!');
            }else{
                $this->addFlash('success', 'Coeur envoyé.');
            }
            return $this->redirectToRoute('profil_show' , ['id' => $cible->getId()]);
        }
    }

    /**
     * Gère la récupération et l'affichage des informations sur les cœurs de l'utilisateur.
     *
     * Vérifie d'abord le profil courant de l'utilisateur (sinon redirige vers la page
     * de connexion). Récupère ensuite :
     * - les cœurs envoyés par l'utilisateur (triés du plus récent au plus ancien) ;
     * - les cœurs reçus par l'utilisateur (triés du plus récent au plus ancien) ;
     * - les matchs réciproques grâce à la méthode findMatchs() du CoeurRepository.
     *
     * Transmet enfin ces listes à la vue coeur/mes_coeurs.html.twig pour l'affichage.
     */
    #[Route('/mes-coeurs', name: 'coeur_mes_coeurs', methods: ['GET'])]
    public function mesCoeurs(Request $request, ProfilRepository $repo, CoeurRepository $coeurRepo): Response
    {
        $profil = $this->profilCourant($request,$repo);

        if(!$profil){
            $this->addFlash('echec', ' Choisissez d abord un profil.');
            return $this->redirectToRoute('demo_connexion');
        }

        $envoyes = $coeurRepo->findBy(['emetteur' => $profil], ['dateEnvoi' => 'DESC']);
        $recus = $coeurRepo->findBy(['destinataire' => $profil], ['dateEnvoi' => 'DESC']);
        $matchs = $coeurRepo->findMatchs($profil);

        return $this->render('coeur/mes_coeurs.html.twig', [
            'envoyes' => $envoyes,
            'recus' => $recus,
            'matchs' => $matchs,
        ]);
    }

    /**
     * Gère la suppression du cœur choisi par l'utilisateur.
     *
     * Vérifie d'abord la validité du jeton CSRF soumis via le formulaire POST,
     * puis recherche le cœur en base de données et vérifie son existence (sinon lève
     * une erreur 404). Vérifie ensuite le profil courant de l'utilisateur (sinon
     * redirige vers la page de connexion) et s'assure que le cœur a bien été émis
     * par ce profil (sinon lève une erreur 403).
     *
     * Supprime enfin le cœur en base de données, affiche un message flash de succès
     * et redirige vers la page des cœurs (coeur_mes_coeurs).
     */
    #[Route('/coeurs/{id<\d+>}/retirer', name: 'coeur_retirer', methods: ['POST'])]
    public function retirer(int $id, Request $request, ProfilRepository $repo, CoeurRepository $coeurRepo, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('coeur_retirer_'. $id ,$request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }

        $coeur = $coeurRepo->find($id);

        if(!$coeur){
            throw $this->createNotFoundException('Coeur Inexistant');
        }

        $profil = $this->profilCourant($request,$repo);

        if(!$profil){
            $this->addFlash('echec', ' Choisissez d abord un profil.');
            return $this->redirectToRoute('demo_connexion'); 
        }else if($coeur->getEmetteur()->getId() !== $profil->getId()){
             throw $this->createAccessDeniedException('Vous ne pouvez pas retirer ce coeur.');
        }else{
            $em->remove($coeur);
            $em->flush();
            $this->addFlash('success', 'Coeur supprimé avec succès.');
            return $this->redirectToRoute('coeur_mes_coeurs');            
        }
    }

}
