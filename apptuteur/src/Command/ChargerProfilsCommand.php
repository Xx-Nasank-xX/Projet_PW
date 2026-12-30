<?php

namespace App\Command;

use App\Entity\Profil;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:charger-profils',
    description: 'Add a short description for your command',
)]
class ChargerProfilsCommand extends Command
{
    public function __construct(private EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input,OutputInterface $output): int
    {   
        // Ajout de 11 comptes dans la base de données
        $donnees = [
            ["Lune29", "1998-05-12", "Brest", "Cinéma et randonnée."],
            ["Pixel35", "1995-11-03", "Rennes", "Jeux et cuisine."],
            ["Maree29", "2000-02-18", "Brest", "Musique et voile."],
            ["Escapade", "1993-08-21", "Quimper", "Voyages et lecture."],
            ["Noatarty", "2005-10-12", "Quimper", "Tir à l'arc et lecture."],
            ["HarpeSaumon152", "2006-10-24", "Rennes", "Jeux et cuisine."],
            ["HelloKitty", "1990-01-18", "Brest", "Musique et dessin."],
            ["Hello23", "2003-07-01", "Quimper", "Peluches et art."],
            ["Gotaga", "2001-06-13", "Brest", "Natation et randonnée."],
            ["Kameto", "1998-04-16", "Rennes", "Jeux et sport."],
            ["Doigby", "1970-09-29", "Rennes", "Musique et jeux."],
        ];
        
        $repo = $this->em->getRepository(Profil::class);

        foreach ($donnees as [$pseudo, $date, $ville, $description]) {
            if ($repo->findOneBy(["pseudo" => $pseudo])) {
                continue;
            }
            $profil = new Profil();
            $profil->setPseudo($pseudo);
            $profil->setDateNaissance(new \DateTimeImmutable($date));
            $profil->setVille($ville);
            $profil->setDescription($description);
            $this->em->persist($profil);
        }

        $this->em->flush();
        $output->writeln("Profils enregistrés.");

        return Command::SUCCESS;
    }

}
