<?php

declare(strict_types=1);

namespace App\Tests\Unit\Controller;

use App\Controller\TodoController;
use App\Entity\Todo;
use App\Repository\TodoRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class TodoControllerTest extends TestCase
{
    private EntityManagerInterface&MockObject $em;
    private TodoRepository&MockObject $repository;
    private SerializerInterface&MockObject $serializer;
    private ValidatorInterface&MockObject $validator;
    private TodoController $controller;

    protected function setUp(): void
    {
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->repository = $this->createMock(TodoRepository::class);
        $this->serializer = $this->createMock(SerializerInterface::class);
        $this->validator = $this->createMock(ValidatorInterface::class);

        $this->controller = new TodoController(
            $this->em,
            $this->repository,
            $this->serializer,
            $this->validator,
        );
    }

    // --- list() ---

    public function testListReturnsEmptyArrayWhenNoTodos(): void
    {
        $this->repository->expects($this->once())
            ->method('findAllOrderedByCreatedAt')
            ->willReturn([]);

        $this->serializer->expects($this->once())
            ->method('serialize')
            ->with([], 'json', ['groups' => ['todo:read']])
            ->willReturn('[]');

        $response = $this->controller->list();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('[]', $response->getContent());
    }

    public function testListReturnsTodosFromRepository(): void
    {
        $todos = [$this->makeTodo(1, 'First'), $this->makeTodo(2, 'Second'), $this->makeTodo(3, 'Third')];
        $json = '[{"id":1},{"id":2},{"id":3}]';

        $this->repository->expects($this->once())
            ->method('findAllOrderedByCreatedAt')
            ->willReturn($todos);

        $this->serializer->expects($this->once())
            ->method('serialize')
            ->with($todos, 'json', ['groups' => ['todo:read']])
            ->willReturn($json);

        $response = $this->controller->list();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame($json, $response->getContent());
    }

    // --- create() ---

    public function testCreateReturns201AndPersistsTodo(): void
    {
        $todo = $this->makeTodo(1, 'Buy milk');
        $json = '{"id":1,"title":"Buy milk","completed":false}';

        $this->serializer->expects($this->once())->method('deserialize')
            ->willReturn($todo);

        $this->validator->expects($this->once())
            ->method('validate')
            ->willReturn(new ConstraintViolationList());

        $this->em->expects($this->once())->method('persist')->with($todo);
        $this->em->expects($this->once())->method('flush');

        $this->serializer->expects($this->once())->method('serialize')
            ->willReturn($json);

        $request = new Request(content: '{"title":"Buy milk"}');
        $response = $this->controller->create($request);

        $this->assertSame(201, $response->getStatusCode());
        $this->assertSame($json, $response->getContent());
    }

    public function testCreateReturns422WhenTitleViolationExists(): void
    {
        $todo = new Todo();

        $this->serializer->expects($this->once())->method('deserialize')->willReturn($todo);

        $violation = $this->createMock(ConstraintViolation::class);
        $violation->expects($this->once())->method('getPropertyPath')->willReturn('title');
        $violation->expects($this->once())->method('getMessage')->willReturn('This value should not be blank.');
        $violations = new ConstraintViolationList([$violation]);

        $this->validator->expects($this->once())->method('validate')->willReturn($violations);

        $this->em->expects($this->never())->method('persist');

        $request = new Request(content: '{}');
        $response = $this->controller->create($request);

        $this->assertSame(422, $response->getStatusCode());
        $body = json_decode((string) $response->getContent(), true);
        $this->assertArrayHasKey('errors', $body);
    }

    public function testCreateReturns422WhenTitleTooLong(): void
    {
        $todo = new Todo();

        $this->serializer->expects($this->once())->method('deserialize')->willReturn($todo);

        $violation = $this->createMock(ConstraintViolation::class);
        $violation->expects($this->once())->method('getPropertyPath')->willReturn('title');
        $violation->expects($this->once())->method('getMessage')->willReturn('This value is too long.');
        $violations = new ConstraintViolationList([$violation]);

        $this->validator->expects($this->once())->method('validate')->willReturn($violations);

        $this->em->expects($this->never())->method('persist');

        $request = new Request(content: (string) json_encode(['title' => str_repeat('x', 256)]));
        $response = $this->controller->create($request);

        $this->assertSame(422, $response->getStatusCode());
    }

    // --- show() ---

    public function testShowReturns200WithExistingTodo(): void
    {
        $todo = $this->makeTodo(5, 'Existing');
        $json = '{"id":5,"title":"Existing"}';

        $this->repository->expects($this->once())
            ->method('find')
            ->with(5)
            ->willReturn($todo);

        $this->serializer->expects($this->once())->method('serialize')->willReturn($json);

        $response = $this->controller->show(5);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame($json, $response->getContent());
    }

    public function testShowReturns404WhenTodoNotFound(): void
    {
        $this->repository->expects($this->once())
            ->method('find')
            ->with(99999)
            ->willReturn(null);

        $response = $this->controller->show(99999);

        $this->assertSame(404, $response->getStatusCode());
        $body = json_decode((string) $response->getContent(), true);
        $this->assertArrayHasKey('error', $body);
    }

    // --- update() ---

    public function testUpdateReturns200AndFlushesOnSuccess(): void
    {
        $todo = $this->makeTodo(1, 'Original');
        $json = '{"id":1,"title":"Updated","completed":true}';

        $this->repository->expects($this->once())->method('find')->with(1)->willReturn($todo);

        $this->serializer->expects($this->once())->method('deserialize')->willReturn($todo);

        $this->validator->expects($this->once())->method('validate')->willReturn(new ConstraintViolationList());

        $this->em->expects($this->once())->method('flush');

        $this->serializer->expects($this->once())->method('serialize')->willReturn($json);

        $request = new Request(content: '{"title":"Updated","completed":true}');
        $response = $this->controller->update(1, $request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame($json, $response->getContent());
    }

    public function testUpdateKeepsExistingTitleWhenOnlyCompletedProvided(): void
    {
        $todo = $this->makeTodo(1, 'Original title');

        $this->repository->expects($this->once())->method('find')->willReturn($todo);
        $this->serializer->expects($this->once())->method('deserialize')->willReturn($todo);
        $this->validator->expects($this->once())->method('validate')->willReturn(new ConstraintViolationList());
        $this->serializer->expects($this->once())->method('serialize')
            ->willReturnCallback(fn ($t) => json_encode(['title' => $t->getTitle(), 'completed' => $t->isCompleted()]));
        $this->em->expects($this->once())->method('flush');

        $request = new Request(content: '{"completed":true}');
        $response = $this->controller->update(1, $request);

        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode((string) $response->getContent(), true);
        $this->assertSame('Original title', $body['title']);
    }

    public function testUpdateReturns404WhenTodoNotFound(): void
    {
        $this->repository->expects($this->once())->method('find')->with(99999)->willReturn(null);

        $request = new Request(content: '{"title":"x"}');
        $response = $this->controller->update(99999, $request);

        $this->assertSame(404, $response->getStatusCode());
    }

    public function testUpdateReturns422OnValidationFailure(): void
    {
        $todo = $this->makeTodo(1, 'Existing');

        $this->repository->expects($this->once())->method('find')->willReturn($todo);
        $this->serializer->expects($this->once())->method('deserialize')->willReturn($todo);

        $violation = $this->createMock(ConstraintViolation::class);
        $violation->expects($this->once())->method('getPropertyPath')->willReturn('title');
        $violation->expects($this->once())->method('getMessage')->willReturn('This value should not be blank.');
        $this->validator->expects($this->once())->method('validate')->willReturn(new ConstraintViolationList([$violation]));

        $this->em->expects($this->never())->method('flush');

        $request = new Request(content: '{"title":""}');
        $response = $this->controller->update(1, $request);

        $this->assertSame(422, $response->getStatusCode());
    }

    // --- delete() ---

    public function testDeleteReturns204AndRemovesTodo(): void
    {
        $todo = $this->makeTodo(1, 'To delete');

        $this->repository->expects($this->once())->method('find')->with(1)->willReturn($todo);
        $this->em->expects($this->once())->method('remove')->with($todo);
        $this->em->expects($this->once())->method('flush');

        $response = $this->controller->delete(1);

        $this->assertSame(204, $response->getStatusCode());
    }

    public function testDeleteReturns404WhenTodoNotFound(): void
    {
        $this->repository->expects($this->once())->method('find')->with(99999)->willReturn(null);

        $response = $this->controller->delete(99999);

        $this->assertSame(404, $response->getStatusCode());
    }

    // --- helpers ---

    private function makeTodo(int $id, string $title): Todo
    {
        $todo = new Todo();
        $todo->setTitle($title);

        $ref = new \ReflectionProperty(Todo::class, 'id');
        $ref->setValue($todo, $id);

        return $todo;
    }
}
