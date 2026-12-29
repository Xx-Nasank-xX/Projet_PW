<?php

namespace App\Controller;

use App\Entity\Coeur;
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
}
