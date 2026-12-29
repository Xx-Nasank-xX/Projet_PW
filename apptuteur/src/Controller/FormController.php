<?php
// src/Controller/FormController.php
namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class FormController
{   
    private const SECTEUR  = ['banque-assurance' => 'Banque / Assurance', 'industrie' => 'Industrie', 'sante' => 'Santé','services-numeriques' => 'Services numériques', 'administration' => 'Administration',];
    private const COMPETENCES = ['web' => 'Développement web', 'java' => 'Java', 'devops' => 'DevOps','cyber' => 'Cybersécurité', 'data' => 'Data / IA',];
    private const LANGUES = ['fr' => 'Français', 'an' => 'Anglais', 'es' => 'Espagnol', 'al' => 'Allemand', 'br' => 'Breton'];
    private const CIVILITE = ['M' => 'M', 'Mme' => 'Mme'];

    private function formulaire(array $valeurs = [], array $erreurs = []): string
    {   
        $cases = '
        <!DOCTYPE html>
        <html lang="fr">
        <head>
            <meta charset="UTF-8">
            <title>Nouveau tuteur</title>
        </head>
        <body>
            <h1>Inscription d\'un tuteur</h1>
        ';

        foreach ($erreurs as $erreur) {
            $cases .= '<p style="color:red">'. htmlspecialchars($erreur) . '</p>';
        }

        $cases .= '
        <form action="/tuteur/enregistrer" method="post">
            <label>Nom :
                <input type="text" name="nom" value="'. htmlspecialchars($valeurs['nom'] ?? '', ENT_QUOTES, 'UTF-8'). '" required>
            </label><br>

            <label>Prénom :
                <input type="text" name="prenom" value="'. htmlspecialchars($valeurs['prenom'] ?? '', ENT_QUOTES, 'UTF-8'). '" required>
            </label><br>

            <label>Email :
                <input type="email" name="email" value="'. htmlspecialchars($valeurs['email'] ?? '', ENT_QUOTES, 'UTF-8'). '" required>
            </label><br>
        ';

        foreach (self::CIVILITE as $code => $libelle) {
            $coche = ($valeurs['civilite'] ?? '') === $code ? 'checked': '';
            $cases .= '<input type="radio" name="civilite" value="' . $code . '" id="civ-' . $code . '" '. $coche .'><label for="civ-' . $code . '"> ' . $libelle . '</label>';
        }
        $cases .= '<br>';

        $cases .= '<select name="secteur">';
        foreach (self::SECTEUR as $code => $libelle) {
            $coche = ($valeurs['secteur'] ?? '') === $code ? 'selected': '';
            $cases .= '<option value="' . $code . '" '. $coche . '>' . $libelle . '</option>';
        }
        $cases .= '</select><br>';

        foreach (self::COMPETENCES as $code => $libelle) {
            $coche = in_array($code, $valeurs['competences'] ?? [], true) ? 'checked' : '';
            $cases .= '<label><input type="checkbox" name="competences[]"
            value="' . $code .'" ' .$coche . '>' . $libelle . '</label><br>';
        }

        $cases .= '<select name="langues[]" multiple size="5">';
        foreach (self::LANGUES as $code => $libelle) {
            $coche = in_array($code, $valeurs['langues'] ?? [], true) ? 'selected' : '';
            $cases .= '<option value="' . $code . '" ' . $coche . '> ' . $libelle . '</option>';
        }
        $cases .= '</select><br>';

        $cases .= '
        <label for="nombre">Nombre maximum de stagiaires :</label>
        <input type="number" id="nombre" name="nombre"
            min="1" max="5" value="'. htmlspecialchars((string) ($valeurs['nombre'] ?? ''), ENT_QUOTES, 'UTF-8'). '"><br>
        ';

        $cases .= '
            <label for="date">Disponible à partir du :</label>
            <input type="date" id="date" name="date" value="'. htmlspecialchars((string) ($valeurs['date'] ?? ''), ENT_QUOTES, 'UTF-8'). '"><br>
        ';

        $cases .= '
            <label for="commentaire">Commentaire :</label>
            <textarea name="commentaire" id="commentaire">'. htmlspecialchars($valeurs['commentaire'] ?? '', ENT_QUOTES, 'UTF-8'). '</textarea><br>

            <button type="submit">Enregistrer</button>
            </form>
        </body>
        </html>
        ';

        return $cases;
       
    }

    #[Route('/tuteur/nouveau', methods: ['GET'])]
    public function nouveau(): Response
    {
        return new Response($this->formulaire());
    }

    #[Route('/tuteur/enregistrer', methods: ['POST'])]
    public function enregistrer(Request $request): Response
    {
        $valeurs = [
            'nom' => $request->request->get('nom', ''),
            'prenom' => $request->request->get('prenom', ''),
            'email' => $request->request->get('email', ''),
            'civilite' => $request->request->get('civilite', ''),
            'secteur' => $request->request->get('secteur', ''),
            'competences' => $request->request->all('competences'),
            'langues' => $request->request->all('langues'),
            'nombre' => $request->request->get('nombre', ''),
            'date' => $request->request->get('date', ''),
            'commentaire' => $request->request->get('commentaire', ''),
        ];

        $nom = $valeurs['nom'];
        $prenom = $valeurs['prenom'];
        $email = $valeurs['email'];
        $civilite = $valeurs['civilite'];
        $secteur = $valeurs['secteur'];
        $competences = $valeurs['competences'];
        $langues = $valeurs['langues'];
        $nombre = $valeurs['nombre'];
        $date = $valeurs['date'];
        $commentaire = $valeurs['commentaire'];

        $erreurs = [];

        if(trim($nom)=== ''){
            $erreurs[] = "le nom est obligatoire.";
        }

        if(trim($prenom)=== ''){
            $erreurs[] = "le prenom est obligatoire.";
        }

        if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
            $erreurs[] = "le mail est invalide.";
        }

        $civiliteValide = array_keys(self::CIVILITE);

        if(!in_array($civilite, $civiliteValide, true)){
             $erreurs[] = "la civilité est invalide.";
        }

        $secteurValides = array_keys(self::SECTEUR);

        if(!in_array($secteur, $secteurValides, true)){
             $erreurs[] = "le secteur est invalide.";
        }

        $competencesAutorisees = ['web', 'java', 'devops','cyber','data'];

        if (count($competences) === 0) {
            $erreurs[] = "Vous devez cocher au moins une compétence.";
        }

        foreach ($competences as $competence) {
            if (!in_array($competence, $competencesAutorisees, true)) {
                $erreurs[] = "Une compétence sélectionnée est invalide.";
                break;
            }
        }

        
        if (!empty($erreurs)) {
            return new Response($this->formulaire($valeurs, $erreurs));
        }
        $html = '<h1>Récapitulatif du tuteur</h1>';
        $html .= '<table border="1">';
        $html .= '<tr><th>Champ</th><th>Valeur</th></tr>';

        $html .= '<tr><td>Nom</td><td>'
            . htmlspecialchars($valeurs['nom']) . '</td></tr>';

        $html .= '<tr><td>Prénom</td><td>'
            . htmlspecialchars($valeurs['prenom']) . '</td></tr>';

        $html .= '<tr><td>Email</td><td>'
            . htmlspecialchars($valeurs['email']) . '</td></tr>';

        $html .= '<tr><td>Civilité</td><td>'
            . htmlspecialchars(self::CIVILITE[$valeurs['civilite']])
            . '</td></tr>';

        $html .= '<tr><td>Secteur</td><td>'
            . htmlspecialchars(self::SECTEUR[$valeurs['secteur']])
            . '</td></tr>';

        $libellesCompetences = [];
        foreach ($valeurs['competences'] as $code) {
            $libellesCompetences[] = self::COMPETENCES[$code];
        }

        $html .= '<tr><td>Compétences</td><td>'
            . htmlspecialchars(implode(', ', $libellesCompetences))
            . '</td></tr>';

        $libellesLangues = [];
        foreach ($valeurs['langues'] as $code) {
            $libellesLangues[] = self::LANGUES[$code];
        }

        $html .= '<tr><td>Langues</td><td>'
            . htmlspecialchars(implode(', ', $libellesLangues))
            . '</td></tr>';

        $html .= '<tr><td>Nombre maximum de stagiaires</td><td>'
            . htmlspecialchars((string) $valeurs['nombre']) . '</td></tr>';

        $html .= '<tr><td>Date de disponibilité</td><td>'
            . htmlspecialchars($valeurs['date'] ?? '') . '</td></tr>';

        $html .= '<tr><td>Commentaire</td><td>'
            . htmlspecialchars($valeurs['commentaire'] ?? '') . '</td></tr>';

        $html .= '</table>';

        return new Response($html);
    }

    
    #[Route('/search_tuteur', methods: ['GET'])]
    public function rechercher(): Response
    {
        $html = '<!DOCTYPE html>
        <html lang="fr">
        <head>
            <meta charset="UTF-8">
            <title>Recherche de tuteurs</title>
        </head>
        <body>
            <h1>Rechercher un tuteur</h1>

            <form action="/search_tuteur" method="post">

                <label for="nom">Nom :</label>
                <input type="text" id="nom" name="nom"><br><br>

                <p>Compétences :</p>';

        foreach (self::COMPETENCES as $code => $libelle) {
            $html .= '<label>
                <input type="checkbox" name="competences[]" value="' . $code . '">'
                . $libelle . '
            </label><br>';
        }

        $html .= '<br><label for="langues">Langues :</label><br>
            <select id="langues" name="langues[]" multiple size="5">';

        foreach (self::LANGUES as $code => $libelle) {
            $html .= '<option value="' . $code . '">' . $libelle . '</option>';
        }

        $html .= '</select><br><br>
            <button type="submit">Rechercher</button>
            </form>
        </body>
        </html>';

        return new Response($html);
    }

    
    #[Route('/search_tuteur', methods: ['POST'])]
    public function verify(Request $request): Response
    {
        $tuteurs = [
            [
                'nom' => 'Johnson',
                'prenom' => 'Paul',
                'competences' => ['java', 'devops'],
                'langues' => ['fr', 'an']
            ],
            [
                'nom' => 'Walberg',
                'prenom' => 'Mark',
                'competences' => ['web', 'cyber'],
                'langues' => ['an']
            ],
            [
                'nom' => 'Le Gall',
                'prenom' => 'Maëlle',
                'competences' => ['data', 'java', 'cyber'],
                'langues' => ['fr', 'br', 'an']
            ],
        ];

        $nomRecherche = trim($request->request->get('nom', ''));
        $competencesRecherchees = $request->request->all('competences');
        $languesRecherchees = $request->request->all('langues');

        $html = '<h1>Résultats de la recherche</h1>';
        $nombreResultats = 0;

        foreach ($tuteurs as $tuteur) {

            if ($nomRecherche !== '' && stripos($tuteur['nom'], $nomRecherche) === false) {
                continue;
            }

            if (count(array_diff($competencesRecherchees,$tuteur['competences'])) > 0) {
                continue;
            }
            if (!empty($languesRecherchees) && count(array_intersect($languesRecherchees, $tuteur['langues'])) === 0) {
                continue;
            }
            $nombreResultats++;

            $html .= '<h2>'
                . htmlspecialchars($tuteur['prenom'], ENT_QUOTES, 'UTF-8')
                . ' '
                . htmlspecialchars($tuteur['nom'], ENT_QUOTES, 'UTF-8')
                . '</h2>';

            $html .= '<p>Compétences : '
                . htmlspecialchars(implode(', ', $tuteur['competences']))
                . '</p>';

            $html .= '<p>Langues : '
                . htmlspecialchars(implode(', ', $tuteur['langues']))
                . '</p>';
        }

        if ($nombreResultats === 0) {
            $html .= '<p>Aucun tuteur ne correspond à votre recherche.</p>';
        }

        $html .= '<p><a href="/search_tuteur">Nouvelle recherche</a></p>';

        return new Response($html);
    }


}
