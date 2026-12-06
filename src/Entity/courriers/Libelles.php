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
    
    #[ORM\Column(type: 'boolean', options: ['default' => true])]
    protected ?bool $canDelete = true;
    
    public function getUtilisateur(): ?Utilisateurs
    {
        return $this->utilisateur;
    }
    
    public function setUtilisateur(?Utilisateurs $utilisateur): self
    {
        $this->utilisateur = $utilisateur;
        return $this;
    }
    
    public function getCanDelete(): ?bool
    {
        return $this->canDelete;
    }
    
    public function setCanDelete(?bool $canDelete): self
    {
        $this->canDelete = $canDelete;
        return $this;
    }
    
}
