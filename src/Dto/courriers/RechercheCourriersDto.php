<?php

namespace App\Dto\courriers;

use Symfony\Component\Validator\Constraints as Assert;

class RechercheCourriersDto
{
    #[Assert\Type("string")]
    public ?string $reference = null;

    #[Assert\Type("string")]
    public ?string $object = null;

    #[Assert\Type("string")]
    public ?string $description = null;

    #[Assert\Type("string")]
    public ?string $nom = null;

    #[Assert\Type("string")]
    public ?string $prenom = null;

    #[Assert\Type("string")]
    public ?string $email = null;

    #[Assert\Type("string")]
    public ?string $telephone = null;

    #[Assert\Type(\DateTimeInterface::class)]
    public ?\DateTimeInterface $dateDebut = null;

    #[Assert\Type(\DateTimeInterface::class)]
    public ?\DateTimeInterface $dateFin = null;

    #[Assert\Type(\DateTimeInterface::class)]
    public ?\DateTimeInterface $dateReceptionDebut = null;

    #[Assert\Type(\DateTimeInterface::class)]
    public ?\DateTimeInterface $dateReceptionFin = null;

     #[Assert\Type(\DateTimeInterface::class)]
    public ?\DateTimeInterface $dateMessageDebut = null;

    #[Assert\Type(\DateTimeInterface::class)]
    public ?\DateTimeInterface $dateMessageFin = null;

    #[Assert\Type("integer")]
    public ?int $numero = null;

    #[Assert\Type("integer")]
    public ?int $numeroExpediteur = null;

    #[Assert\Type("integer")]
    public ?int $numeroDestinataire = null;


    #[Assert\Choice(choices: ["en_cours", "finalise","en_attente"])]
    public ?string $statut = null;
    #[Assert\Type(\DateTimeInterface::class)]
    public ?\DateTimeInterface $date = null;
    public ?bool $isConfidentiel = null;
    #[Assert\Type("string")]
    public ?string $bordureau = null;
    public ?int $matricule = null;
    public ?string $employeur = null;
    public ?int $entiteId = null;
    public ?int $libelleId = null;
}
