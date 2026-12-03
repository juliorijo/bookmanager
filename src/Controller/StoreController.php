<?php

namespace BookManager\Controller;

use BookManager\Repository\StoreRepository;
use BookManager\Security\Auth;
use BookManager\Security\Csrf;
use BookManager\Validation\StoreValidator;
use PDOException;

final class StoreController
{
    public function __construct(
        private readonly Auth $auth,
        private readonly StoreRepository $stores
    ) {
    }

    public function index(): array
    {
        $this->auth->requireAdmin();

        return [
            'page' => 'stores/index',
            'title' => 'Tiendas',
            'active' => 'stores',
            'data' => ['stores' => $this->stores->all()],
        ];
    }

    public function form(?string $id = null, array $values = [], array $errors = [], int $status = 200): array
    {
        $this->auth->requireAdmin();
        $store = $id === null ? null : $this->stores->find($id);
        if ($id !== null && $store === null) {
            return $this->error(404, 'La tienda solicitada no existe.');
        }

        return [
            'page' => 'stores/form',
            'title' => $id === null ? 'Nueva tienda' : 'Editar tienda',
            'active' => 'stores',
            'status' => $status,
            'data' => [
                'values' => $values !== [] ? $values : ($store ?? $this->emptyStore()),
                'errors' => $errors,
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
        if ($id !== null && $this->stores->find($id) === null) {
            return $this->error(404, 'La tienda solicitada no existe.');
        }

        if ($id !== null) {
            $input['id_tienda'] = $id;
        }
        $result = StoreValidator::validate($input);
        if ($result['errors'] !== []) {
            return $this->form($id, $result['values'], $result['errors'], 422);
        }

        if ($id === null && $this->stores->find($result['values']['id_tienda']) !== null) {
            $result['errors']['id_tienda'] = 'Ese identificador de tienda ya existe.';
            return $this->form(null, $result['values'], $result['errors'], 422);
        }

        try {
            if ($id === null) {
                $this->stores->create($result['values']);
            } else {
                $this->stores->update($id, $result['values']);
            }
        } catch (PDOException $exception) {
            if ($id === null && $this->isDuplicateKey($exception)) {
                $result['errors']['id_tienda'] = 'Ese identificador de tienda ya existe.';
                return $this->form(null, $result['values'], $result['errors'], 422);
            }

            throw $exception;
        }

        return ['redirect' => '?page=stores'];
    }

    public function delete(string $method, string $id, ?string $csrfToken): array
    {
        $this->auth->requireAdmin();
        $rejection = $this->mutationRejection($method, $csrfToken);
        if ($rejection !== null) {
            return $rejection;
        }
        if (!$this->stores->delete($id)) {
            return $this->error(404, 'La tienda solicitada no existe.');
        }

        return ['redirect' => '?page=stores'];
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

    private function emptyStore(): array
    {
        return [
            'id_tienda' => '',
            'nombre_tienda' => '',
            'direcc_tienda' => '',
            'ciudad' => '',
            'estado' => '',
            'pais' => '',
            'cod_postal' => '',
            'terminos' => '',
        ];
    }
}
