<?php

namespace BookManager\Controller;

use BookManager\Repository\PublisherRepository;
use BookManager\Repository\TitleRepository;
use BookManager\Security\Auth;
use BookManager\Security\Csrf;
use BookManager\Validation\TitleValidator;
use PDOException;

final class TitleController
{
    public function __construct(
        private readonly Auth $auth,
        private readonly TitleRepository $titles,
        private readonly PublisherRepository $publishers
    ) {
    }

    public function index(): array
    {
        $this->auth->requireAdmin();

        return [
            'page' => 'titles/index',
            'title' => 'Títulos',
            'active' => 'titles',
            'data' => ['titles' => $this->titles->all()],
        ];
    }

    public function form(?string $id = null, array $values = [], array $errors = [], int $status = 200): array
    {
        $this->auth->requireAdmin();
        $title = $id === null ? null : $this->titles->find($id);
        if ($id !== null && $title === null) {
            return $this->error(404, 'El título solicitado no existe.');
        }
        if ($title !== null) {
            $title['fecha_pub'] = str_replace(' ', 'T', substr((string) $title['fecha_pub'], 0, 16));
        }
        $formValues = $values !== [] ? $values : ($title ?? $this->emptyTitle());
        if (isset($formValues['fecha_pub'])) {
            $formValues['fecha_pub'] = str_replace(' ', 'T', substr((string) $formValues['fecha_pub'], 0, 16));
        }

        return [
            'page' => 'titles/form',
            'title' => $id === null ? 'Nuevo título' : 'Editar título',
            'active' => 'titles',
            'status' => $status,
            'data' => [
                'values' => $formValues,
                'errors' => $errors,
                'publishers' => $this->publishers->all(),
                'isEdit' => $id !== null,
            ],
        ];
    }

    public function save(string $method, ?string $id, array $input, ?string $csrfToken): array
    {
        $this->auth->requireAdmin();
        $rejection = $this->mutationRejection($method, $csrfToken);
        if ($rejection !== null) {
            return $rejection;
        }
        if ($id !== null && $this->titles->find($id) === null) {
            return $this->error(404, 'El título solicitado no existe.');
        }

        if ($id !== null) {
            $input['id_titulo'] = $id;
        }
        $publisherIds = array_column($this->publishers->all(), 'id_pub');
        $result = TitleValidator::validate($input, $publisherIds);
        if ($result['errors'] !== []) {
            return $this->form($id, $result['values'], $result['errors'], 422);
        }

        if ($id === null && $this->titles->find($result['values']['id_titulo']) !== null) {
            $result['errors']['id_titulo'] = 'Ese identificador de título ya existe.';
            return $this->form(null, $result['values'], $result['errors'], 422);
        }

        try {
            if ($id === null) {
                $this->titles->create($result['values']);
            } else {
                $this->titles->update($id, $result['values']);
            }
        } catch (PDOException $exception) {
            if ($id === null && $this->isDuplicateKey($exception)) {
                $result['errors']['id_titulo'] = 'Ese identificador de título ya existe.';
                return $this->form(null, $result['values'], $result['errors'], 422);
            }

            throw $exception;
        }

        return ['redirect' => '?page=titles'];
    }

    public function delete(string $method, string $id, ?string $csrfToken): array
    {
        $this->auth->requireAdmin();
        $rejection = $this->mutationRejection($method, $csrfToken);
        if ($rejection !== null) {
            return $rejection;
        }
        if (!$this->titles->delete($id)) {
            return $this->error(404, 'El título solicitado no existe.');
        }

        return ['redirect' => '?page=titles'];
    }

    private function mutationRejection(string $method, ?string $csrfToken): ?array
    {
        if (strtoupper($method) !== 'POST') {
            return $this->error(405, 'Esta acción requiere una solicitud POST.');
        }
        if (!Csrf::verify($csrfToken)) {
            return $this->error(403, 'La solicitud no superó la verificación de seguridad.');
        }

        return null;
    }

    private function error(int $status, string $message): array
    {
        return ['page' => 'error', 'title' => 'Solicitud no completada', 'status' => $status, 'data' => ['message' => $message]];
    }

    private function isDuplicateKey(PDOException $exception): bool
    {
        return $exception->getCode() === '23000' && (int) ($exception->errorInfo[1] ?? 0) === 1062;
    }

    private function emptyTitle(): array
    {
        return [
            'id_titulo' => '',
            'titulo' => '',
            'tipo' => '',
            'id_pub' => '',
            'precio' => '',
            'avance' => '',
            'total_ventas' => '',
            'notas' => '',
            'fecha_pub' => '',
            'contrato' => '',
        ];
    }
}
