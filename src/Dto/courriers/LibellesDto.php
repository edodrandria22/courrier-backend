<?php

namespace App\Dto\courriers;

use Symfony\Component\Validator\Constraints as Assert;

class LibellesDto
{
    #[Assert\NotBlank(message: "Le nom du libellé est obligatoire.")]
    private ?string $name = null;

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): self
    {
        $this->name = $name;
        return $this;
    }
}
