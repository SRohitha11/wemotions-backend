<?php

namespace App\Service;

use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class RoleChecker
{
    public function __construct(private TokenStorageInterface $tokenStorage)
    {
    }

    public function isAdmin(): bool
    {
        $user = $this->getUser();
        return $user && $user->getRole() === 'admin';
    }

    public function isCreator(): bool
    {
        $user = $this->getUser();
        return $user && $user->getRole() === 'creator';
    }

    public function hasRole(string $role): bool
    {
        $user = $this->getUser();
        return $user && $user->getRole() === $role;
    }

    public function getUser(): ?User
    {
        $token = $this->tokenStorage->getToken();
        return $token ? $token->getUser() : null;
    }
}
