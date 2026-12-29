<?php
// src/Controller/MainController.php
namespace App\Controller;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class MainController extends AbstractController
{
    #[Route('/index')]
    public function index(): Response
    {
        return new Response(
            '<html><body>Votre première page</body></html>'
        );
    }

    //#[Route('/bonjour/{nom}', defaults: ['nom' => 'Inconnu'], requirements: ['nom' => '[A-Za-z]+'], methods: ['GET'])]
    #[Route('/bonjour/{nom}', name: 'bonjour', defaults: ['nom' => 'Inconnu'])]
    public function indexbis(String $nom ): Response
    {   
        return $this->render('main/bonjour.html.twig', [
            'nom' => $nom,
        ]);
    }

    public function indexter(String $nombre): Response
    {   
        if (!is_numeric($nombre) || (int)$nombre > 100) {
            return new Response(
                '<html><body>Le nombre n est pas valide.</body></html>'
            );
        }

        return new Response(
            '<html><body>Le nombre est valide : ' . htmlspecialchars($nombre) . '</body></html>'
        );
    }
}
?>