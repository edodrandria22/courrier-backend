<?php

namespace App\Service\courriers;

use App\Dto\courriers\LibellesDto;
use App\Dto\utils\ConditionCriteria;
use App\Entity\courriers\Libelles;
use App\Entity\utilisateurs\Utilisateurs;
use App\Repository\courriers\LibellesRepository;
use App\Service\utils\BaseService;
use Doctrine\ORM\EntityManagerInterface;

class LibellesService extends BaseService
{
    public function __construct(
        private readonly LibellesRepository $repo,
        EntityManagerInterface $entityManager
    ) {
        parent::__construct($entityManager);
    }
    
    protected function getRepository()
    {
        return $this->repo;
    }
    public function getByUser(Utilisateurs $user): array
    {
        $conditions = [
            new ConditionCriteria('utilisateur', $user->getId(), '='),
        ];
        return $this->search($conditions);
     
    }
    
    public function saveLibelle(Utilisateurs $user, string $name): Libelles
    {
        $libelle = new Libelles();
        $libelle->setUtilisateur($user);
        $libelle->setName($name);
        return $this->save($libelle);
    }
    
    public function saveDto(Utilisateurs $user, LibellesDto $dto): Libelles
    {
        return $this->saveLibelle($user, $dto->getName());
    }
    
    public function updateLibelle(int $id, string $name, Utilisateurs $user): Libelles
    {
        $libelle = $this->getVerifierById($id);

        $hasAccess = $libelle->getUtilisateur()?->getId() === $user->getId();

        if (!$hasAccess) {
            throw new \Exception("Vous n'avez pas le droit de modifier ce libellé");
        }

        $libelle->setName($name);

        return $this->save($libelle);
    }
    
    public function updateDto(int $id, LibellesDto $dto, Utilisateurs $user): Libelles
    {
        return $this->updateLibelle($id, $dto->getName(), $user);
    }
    public function ajouterDelete(Libelles $libelles): void
    {
        if($libelles->getCanDelete()){
            $libelles->setCanDelete(false);
            $this->save($libelles);
        }
    }
    
    public function deleteLibelle(int $id, Utilisateurs $user): void
    {
        $libelle = $this->getVerifierById($id);

        $hasAccess = $libelle->getUtilisateur()?->getId() === $user->getId();

        if (!$hasAccess) {
            throw new \Exception("Vous n'avez pas le droit de supprimer ce libellé");
        }
        if(!$libelle->getCanDelete()){
            throw new \Exception("Ce libellé ne peut pas être supprimé, il est utilisé dans d'autres entités");
        }
        $this->delete($libelle);
    }
    
    
    
}