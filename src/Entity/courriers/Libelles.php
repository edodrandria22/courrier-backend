<?php

namespace App\Entity\courriers;

use App\Entity\utilisateurs\Utilisateurs;
use App\Entity\utils\BaseNom;
use App\Repository\courriers\LibellesRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: LibellesRepository::class)]
class Libelles extends BaseNom
{

    #[ORM\ManyToOne(targetEntity: Utilisateurs::class)]
    #[ORM\JoinColumn(nullable: false)]
    protected ?Utilisateurs $utilisateur = null;
    
    public function getUtilisateur(): ?Utilisateurs
    {
        return $this->utilisateur;
    }
    
    public function setUtilisateur(?Utilisateurs $utilisateur): self
    {
        $this->utilisateur = $utilisateur;
        return $this;
    }
}
