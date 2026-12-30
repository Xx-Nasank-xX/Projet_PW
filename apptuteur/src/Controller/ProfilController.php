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
    
    /**
     * Gère la récupération et l'affichage des informations du profil consulté (cœur reçu, cœur envoyé, match).
     *
     * Récupère les informations du profil ciblé et vérifie son existence ainsi que
     * son statut actif (sinon lève une erreur 404). Récupère ensuite le profil courant
     * de l'utilisateur connecté : s'il existe et est différent du profil visité,
     * vérifie si un cœur a été envoyé ou reçu et détermine s'il y a un match.
     *
     * Affiche enfin la vue profil/show.html.twig avec les informations du profil visité et l'état de leurs interactions.
     */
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


    /**
     * Gère l'affichage des profils auxquels l'utilisateur n'a pas encore mis de cœur et qui correspondent aux critères de tri.
     *
     * Vérifie d'abord le profil courant de l'utilisateur (sinon redirige vers la page de connexion).
     * Récupère ensuite les informations du formulaire GET et les nettoie sous forme de chaînes de caractères :
     * - vérifie si les deux critères ageMin et ageMax sont bien des entiers positifs et stocke leurs valeurs (sinon stocke null) ;
     * - vérifie, lorsque les deux critères sont renseignés, que ageMin est bien inférieur ou égal à ageMax (sinon ajoute un message flash d'erreur et passe $erreurs à true) ;
     * - construit un tableau d'exclusion contenant l'identifiant de l'utilisateur courant ainsi que ceux des profils ayant déjà reçu un cœur de sa part ;
     * - appelle decouvrir() du ProfilRepository si aucune erreur n'est détectée pour récupérer les profils correspondants (sinon laisse une liste vide).
     *
     * Affiche enfin la vue profil/decouvrir.html.twig avec les profils correspondants et les critères saisis.
     */
    #[Route('/decouvrir', name: 'profil_decouvrir', methods: ['GET'])]
    public function decouvrir(ProfilRepository $repo, Request $request, CoeurRepository $coeurRepo ): Response
    {   
        $profil = $this->profilCourant($request, $repo);
        $erreurs = false;

        if(!$profil){
            $this->addFlash('echec', ' Choisissez d abord un profil.');
            return $this->redirectToRoute('demo_connexion');
        }

        $valeurs['ville'] = trim((string) $request->query->get('ville'));
        $valeurs['ageMin'] = trim((string) $request->query->get('ageMin'));
        $valeurs['ageMax'] = trim((string) $request->query->get('ageMax'));

        if(ctype_digit($valeurs['ageMin'])){
            $ageMin = (int) $valeurs['ageMin'];
        }     
        else{
             $ageMin = null;
        }

        if(ctype_digit($valeurs['ageMax'])){
            $ageMax = (int) $valeurs['ageMax'];
        }     
        else{
             $ageMax = null;
        }

        if($ageMin != null && $ageMax !== null && $ageMin > $ageMax){
            $this->addFlash('echec', 'L age minimum ne peut pas être superieur à l age maximum.');
            $erreurs = true;
        }

        $exclus = [$profil->getId()];
        foreach ($coeurRepo->findBy(['emetteur' => $profil]) as $coeur) {
            $exclus[] = $coeur->getDestinataire()->getId();
        }

        if(!$erreurs){
            $profilsCorrespondants = $repo->decouvrir($exclus, $valeurs['ville'], $ageMin, $ageMax);
        }else{
            $profilsCorrespondants = [];
        }

        return $this->render('profil/decouvrir.html.twig', [
            'profils' => $profilsCorrespondants,
            'ville' => $valeurs['ville'],
            'ageMin' => $ageMin,
            'ageMax' => $ageMax
        ]);
        
    }
}