<?php

namespace App\Controller;

use App\Service\TuteurProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class TuteurController extends AbstractController
{
    #[Route('/tuteurs', name: 'tuteur_index', methods: ['GET'])]
    public function index(TuteurProvider $provider, Request $request): Response
    {
        $sort = $request->query->get('sort');
        $dir = strtolower($request->query->get('dir', 'asc'));

        $allowedSortFields = ['nom', 'entreprise', 'nb_etudiants'];
        if (!in_array($sort, $allowedSortFields)) {
            $sort = null; 
        }
        
        if (!in_array($dir, ['asc', 'desc'])) {
            $dir = 'asc';
        }

        $tuteurs = $provider->findAll();

        if ($sort !== null) {
            usort($tuteurs, function (array $a, array $b) use ($sort, $dir) {
                if ($sort === 'nb_etudiants') {
                    $valA = count($a['etudiants']);
                    $valB = count($b['etudiants']);
                } else {
                    $valA = $a[$sort];
                    $valB = $b[$sort];
                }

                if ($valA === $valB) {
                    return 0;
                }

                if ($dir === 'asc') {
                    return ($valA < $valB) ? -1 : 1;
                } else {
                    return ($valA > $valB) ? -1 : 1;
                }
            });
        }

        return $this->render('tuteur/index.html.twig', [
            'tuteurs' => $tuteurs,
            'current_sort' => $sort,
            'current_dir' => $dir,
        ]);
    }

    #[Route('/tuteurs/{id}', name: 'tuteur_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id, TuteurProvider $provider): Response
    {
        $tuteur = $provider->find($id);

        if ($tuteur === null) {
            throw $this->createNotFoundException('Tuteur introuvable');
        }

        return $this->render('tuteur/show.html.twig', [
            'tuteur' => $tuteur,
        ]);
    }
}
?>