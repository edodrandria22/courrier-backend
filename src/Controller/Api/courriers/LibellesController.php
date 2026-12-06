<?php

namespace App\Controller\Api\courriers;

use App\Controller\Api\utils\BaseApiController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Annotation\TokenRequired;
use App\Dto\courriers\LibellesDto;
use App\Service\courriers\LibellesService;

#[Route('/libelles')]
class LibellesController extends BaseApiController
{

    public function __construct(
        private readonly LibellesService $libellesService,
    ) {
        
    }
    #[Route('', name: 'api_libelles_index', methods: ['GET'])]
    #[TokenRequired()]
    public function index(Request $request): JsonResponse
    {
        try {
            $user = $this->getUserFromRequest($request);
            $libelles = $this->libellesService->getByUser($user);
            $excludes = ["createdAt","deletedAt"];
            $data = $this->libellesService->transformerArray($libelles, $excludes);
            return $this->jsonSuccess($data);
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 400);
        }
    }

    #[Route('', name: 'api_libelles_creer', methods: ['POST'])]
    #[TokenRequired(['Utilisateur'])]
    public function creer(Request $request): JsonResponse
    {
        try {
            $user = $this->getUserFromRequest($request);
            $dto = $this->deserializeAndValidate(
                $request,
                LibellesDto::class
            );
            $libelle = $this->libellesService->saveDto($user, $dto);
            $excludes = ['createdAt','deletedAt'];
            $data = $libelle->toArray($excludes);
            return $this->jsonSuccess($data);

        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(),  400);
        }
    }

    #[Route('/{id}', name: 'api_libelles_modifier', methods: ['PUT'])]
    #[TokenRequired(['Utilisateur'])]
    public function modifier(int $id, Request $request): JsonResponse
    {
        try {
            $user = $this->getUserFromRequest($request);
            $dto = $this->deserializeAndValidate(
                $request,
                LibellesDto::class
            );
            $libelle = $this->libellesService->updateDto($id, $dto, $user);
            $excludes = ['createdAt','deletedAt'];
            $data = $libelle->toArray($excludes);
            return $this->jsonSuccess($data);

        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(),  400);
        }
    }
    #[Route('/{id}', name: 'api_libelles_supprimer', methods: ['DELETE'])]
    #[TokenRequired(['Utilisateur'])]
    public function supprimer(int $id, Request $request): JsonResponse
    {
        try {
            $user = $this->getUserFromRequest($request);
            $this->libellesService->deleteLibelle($id, $user);
            return $this->jsonSuccess(['message' => 'Libellé supprimé avec succès']);
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(),  400);
        }
    }

}
