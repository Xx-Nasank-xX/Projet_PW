<?php

namespace App\Controller;

use App\Entity\Profil;
use App\Repository\ProfilRepository;
use App\Repository\CoeurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ProfilController extends AbstractController
{

    #[Route('/profils', name: 'profil_index', methods: ['GET'])]
    public function index(ProfilRepository $repo, Request $request): Response
    {
        $ville = trim($request->query->get('ville', ''));
        $pseudo = trim($request->query->get('pseudo', ''));

        return $this->render('profil/index.html.twig', [
            'profils' => $repo->rechercher($ville, $pseudo),
            'ville' => $ville,
            'pseudo' => $pseudo,
        ]);
    }

    #[Route('/profils/{id<\d+>}', name: 'profil_show', methods: ['GET'])]
    public function show(int $id, ProfilRepository $repo, Request $request, CoeurRepository $coeurRepo ): Response
    {   
        $envoye = false; 
        $recu = false; 
        $match = false;
        $profil = $this->profilCourant($request, $repo);
        $cible = $repo->find($id);

        if (!$cible || !$cible->isActif()) {
            throw $this->createNotFoundException('Profil introuvable');
        }

        if($profil->getId() !== $cible->getId()){
            if ((bool)$coeurRepo->findOneBy(['emetteur' => $profil, 'destinataire' => $cible]) !== false){
                $envoye = true;
            }

            if ((bool) $coeurRepo->findOneBy(['emetteur' => $cible ,'destinataire' => $profil]) !== false){
                $recu = true;
            }
        
            $match = $envoye && $recu;
        }

        return $this->render('profil/show.html.twig', [
            'profil' => $cible,
            'envoye' => $envoye,
            'recu' => $recu,
            'match' => $match,
        ]);
    }

    #[Route('/profils/nouveau', name: 'profil_nouveau', methods: ['GET' , 'POST'])]
    public function nouveau(Request $request, ProfilRepository $repo, EntityManagerInterface $em): Response
    {
        $erreurs = [];
        $valeurs = ['pseudo'=> '', 'dateNaissance' => '', 'ville'=>'', 'description'=>''];

        if ($request->isMethod('POST')){

            if (!$this->isCsrfTokenValid('profil_nouveau',$request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide');
            }
            else{

                $valeurs['pseudo'] = trim((string) $request->request->get('pseudo'));
                $valeurs['dateNaissance'] = trim((string) $request->request->get('dateNaissance'));
                $valeurs['ville'] = trim((string) $request->request->get('ville'));
                $valeurs['description'] = trim((string) $request->request->get('description'));

                if(!$valeurs['pseudo'] || mb_strlen($valeurs['pseudo']) > 50 || $repo->findOneBy(['pseudo' => $valeurs['pseudo']])){
                    $erreurs['pseudo'] = 'Pseudo invalide ou déjà utilisé.';
                }

                $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeurs['dateNaissance']);

                if (!$date || $date->format('Y-m-d') !== $valeurs['dateNaissance'] || $date > (new \DateTimeImmutable('today'))->modify('-18 years')) {
                    $erreurs['dateNaissance'] = 'Date invalide ou Personne non majeur.';
                }

                if(!$valeurs['ville'] || mb_strlen($valeurs['ville']) > 100){
                    $erreurs['ville'] = 'Ville invalide.';
                }

                if(!$valeurs['description']){
                    $erreurs['description'] = 'Description vide.';
                }
                
                if((empty($erreurs))){
                    $profil = new Profil();
                    $profil->setPseudo($valeurs['pseudo']);
                    $profil->setDateNaissance($date);
                    $profil->setVille($valeurs['ville']);
                    $profil->setDescription($valeurs['description']);
                    $em->persist($profil);
                    $em->flush();
                    $this->addFlash('success', 'Profil ajouté avec succès.');
                    return $this->redirectToRoute('profil_show', ['id' => $profil->getId()]);
                }
            }
        }

        return $this->render('profil/formulaire.html.twig', [
            'titre' => 'Nouveau profil',
            'action' => 'profil_nouveau',
            'parametres' => [],
            'token_id' => 'profil_nouveau',
            'erreurs' => $erreurs,
            'valeurs' => $valeurs,
        ]);
    }

    #[Route('/profils/{id<\d+>}/modifier', name: 'profil_modifier', methods: ['GET', 'POST'])]
    public function modifier(int $id, Request $request, ProfilRepository $repo, EntityManagerInterface $em): Response
    {   
        $profil = $repo->find($id);
        $erreurs = [];

        if(!$profil){
            throw $this->createNotFoundException('Profil introuvable');
        }
        else{
            $valeurs = ['pseudo'=> $profil->getPseudo(), 'dateNaissance' => $profil->getDateNaissance()->format('Y-m-d'), 'ville'=> $profil->getVille(), 'description'=>$profil->getDescription()];
        }

        if ($request->isMethod('POST')){

            if (!$this->isCsrfTokenValid('profil_modifier_' . $profil->getId(), $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide');
            }

            $valeurs['pseudo'] = trim((string) $request->request->get('pseudo'));
            $valeurs['dateNaissance'] = trim((string) $request->request->get('dateNaissance'));
            $valeurs['ville'] = trim((string) $request->request->get('ville'));
            $valeurs['description'] = trim((string) $request->request->get('description'));

            if (!$valeurs['pseudo'] || mb_strlen($valeurs['pseudo']) > 50) {
                $erreurs['pseudo'] = 'Pseudo invalide.';
            } else {
                $existant = $repo->findOneBy(['pseudo' => $valeurs['pseudo']]);
                if ($existant && $existant->getId() !== $profil->getId()) {
                    $erreurs['pseudo'] = 'Ce pseudo est déjà utilisé.';
                }
            }

            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeurs['dateNaissance']);

            if (!$date || $date->format('Y-m-d') !== $valeurs['dateNaissance'] || $date > (new \DateTimeImmutable('today'))->modify('-18 years')) {
                $erreurs['dateNaissance'] = 'Date invalide ou personne non majeure.';
            }

            if (!$valeurs['ville'] || mb_strlen($valeurs['ville']) > 100) {
                $erreurs['ville'] = 'Ville invalide.';
            }

            if (!$valeurs['description']) {
                $erreurs['description'] = 'Description vide.';
            }

            if((empty($erreurs))){
                $profil->setPseudo($valeurs['pseudo']);
                $profil->setDateNaissance($date);
                $profil->setVille($valeurs['ville']);
                $profil->setDescription($valeurs['description']);
                $em->flush();
                $this->addFlash('success', 'Profil modifié avec succès.');
                return $this->redirectToRoute('profil_show', ['id' => $profil->getId()]);
            }
            
        }

        return $this->render('profil/formulaire.html.twig', [
            'titre' => 'Modifier profil',
            'action' => 'profil_modifier',
            'parametres' => ['id' => $profil->getId()],
            'token_id' => 'profil_modifier_' . $profil->getId(),
            'erreurs' => $erreurs,
            'valeurs' => $valeurs,
        ]);
    }

    private function profilCourant(Request $request, ProfilRepository $repo): ?Profil
    {
        $id = $request->getSession()->get('profil_id');
        $profil = $id ? $repo->find($id) : null;

        return ($profil && $profil->isActif()) ? $profil : null;
    }
}