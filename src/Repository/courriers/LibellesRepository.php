<?php

namespace App\Repository\courriers;

use App\Entity\courriers\Libelles;

use App\Repository\utils\BaseRepository;

use Doctrine\Persistence\ManagerRegistry;
class LibellesRepository extends BaseRepository
{

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Libelles::class);
    }
    
}
