<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Todo;
use App\Repository\TodoRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/todos', name: 'api_todo_')]
class TodoController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly TodoRepository $repository,
        private readonly SerializerInterface $serializer,
        private readonly ValidatorInterface $validator,
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $todos = $this->repository->findAllOrderedByCreatedAt();
        $json = $this->serializer->serialize($todos, 'json', ['groups' => ['todo:read']]);
        ;
        return new JsonResponse(json_decode($json, ), JsonResponse::HTTP_OK);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $todo = $this->serializer->deserialize($request->getContent(), Todo::class, 'json', ['groups' => ['todo:write']]);

        $violations = $this->validator->validate($todo);
        if (count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[$violation->getPropertyPath()] = $violation->getMessage();
            }

            return new JsonResponse(['errors' => $errors], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->em->persist($todo);
        $this->em->flush();

        $json = $this->serializer->serialize($todo, 'json', ['groups' => ['todo:read']]);

        return new JsonResponse(json_decode($json, true), JsonResponse::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $todo = $this->repository->find($id);

        if (!$todo) {
            return new JsonResponse(['error' => 'Todo not found'], JsonResponse::HTTP_NOT_FOUND);
        }

        $json = $this->serializer->serialize($todo, 'json', ['groups' => ['todo:read']]);

        return new JsonResponse(json_decode($json, true), JsonResponse::HTTP_OK);
    }

    #[Route('/{id}', name: 'update', methods: ['PUT'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $todo = $this->repository->find($id);

        if (!$todo) {
            return new JsonResponse(['error' => 'Todo not found'], JsonResponse::HTTP_NOT_FOUND);
        }

        $this->serializer->deserialize($request->getContent(), Todo::class, 'json', [
            'object_to_populate' => $todo,
            'groups' => ['todo:write'],
        ]);

        $violations = $this->validator->validate($todo);
        if (count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[$violation->getPropertyPath()] = $violation->getMessage();
            }

            return new JsonResponse(['errors' => $errors], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->em->flush();

        $json = $this->serializer->serialize($todo, 'json', ['groups' => ['todo:read']]);

        return new JsonResponse(json_decode($json, true), JsonResponse::HTTP_OK);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $todo = $this->repository->find($id);

        if (!$todo) {
            return new JsonResponse(['error' => 'Todo not found'], JsonResponse::HTTP_NOT_FOUND);
        }

        $this->em->remove($todo);
        $this->em->flush();

        return new JsonResponse(status: JsonResponse::HTTP_NO_CONTENT);
    }
}
