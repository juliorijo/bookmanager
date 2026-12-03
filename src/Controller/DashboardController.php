<?php

namespace BookManager\Controller;

use BookManager\Repository\StoreRepository;
use BookManager\Repository\TitleRepository;
use BookManager\Security\Auth;

final class DashboardController
{
    public function __construct(
        private readonly Auth $auth,
        private readonly StoreRepository $stores,
        private readonly TitleRepository $titles
    ) {
    }

    public function home(): array
    {
        $this->auth->requireAdmin();

        return [
            'page' => 'home',
            'title' => 'Inicio',
            'active' => 'home',
            'data' => [
                'storeCount' => count($this->stores->all()),
                'titleCount' => count($this->titles->all()),
            ],
        ];
    }
}
