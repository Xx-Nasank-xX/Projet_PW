# Projet_PW

### Lancement du projet 

Dans le dossier avec le `docker-compose.yml`

```
docker-compose up -d
docker exec -it symfony_app bash
cd apptuteur
composer install
php bin/console doctrine:migrations:migrate
php bin/console app:charger-profils
```

### Liste des routes

![routes](Debug-router.png)

### Choix
* Toutes les réponses aux questions du projet sont regroupées dans le fichier.
* Utilisation de l'IA pour la génération du CSS et pour correction orthographique des réponses sur Reponses.txt.
