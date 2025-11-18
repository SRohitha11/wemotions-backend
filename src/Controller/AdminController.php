<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\RoleChecker;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/admin')]
class AdminController extends AbstractController
{
    public function __construct(private RoleChecker $roleChecker)
    {
    }

    #[Route('/users', name: 'admin_list_users', methods: ['GET'])]
    public function listUsers(EntityManagerInterface $em): JsonResponse
    {
        if (!$this->roleChecker->isAdmin()) {
            return $this->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $users = $em->getRepository(User::class)->findAll();

        $usersData = [];
        foreach ($users as $user) {
            $usersData[] = [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'role' => $user->getRole(),
                'isActive' => $user->getIsActive(),
                'createdAt' => $user->getCreatedAt()->format('Y-m-d H:i:s')
            ];
        }

        return $this->json([
            'success' => true,
            'count' => count($usersData),
            'users' => $usersData
        ]);
    }

    #[Route('/users/{userId<\d+>}/role', name: 'admin_change_role', methods: ['PUT'])]
    public function changeUserRole(int $userId, Request $request, EntityManagerInterface $em): JsonResponse
    {
        if (!$this->roleChecker->isAdmin()) {
            return $this->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $user = $em->getRepository(User::class)->find($userId);
        if (!$user) {
            return $this->json(['success' => false, 'message' => 'User not found'], 404);
        }

        $data = json_decode($request->getContent(), true);
        $newRole = $data['role'] ?? null;

        if (!in_array($newRole, ['admin', 'creator', 'user'])) {
            return $this->json(['success' => false, 'message' => 'Invalid role'], 400);
        }

        $user->setRole($newRole);
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'User role updated',
            'user_id' => $user->getId(),
            'role' => $user->getRole()
        ]);
    }

    #[Route('/users/{userId<\d+>}/deactivate', name: 'admin_deactivate_user', methods: ['PUT'])]
    public function deactivateUser(int $userId, EntityManagerInterface $em): JsonResponse
    {
        if (!$this->roleChecker->isAdmin()) {
            return $this->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $user = $em->getRepository(User::class)->find($userId);
        if (!$user) {
            return $this->json(['success' => false, 'message' => 'User not found'], 404);
        }

        $user->setIsActive(false);
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'User deactivated'
        ]);
    }

    #[Route('/stats', name: 'admin_stats', methods: ['GET'])]
    public function getStats(EntityManagerInterface $em): JsonResponse
    {
        if (!$this->roleChecker->isAdmin()) {
            return $this->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $totalUsers = $em->getRepository(User::class)->count([]);
        $admins = $em->getRepository(User::class)->count(['role' => 'admin']);
        $creators = $em->getRepository(User::class)->count(['role' => 'creator']);
        $regularUsers = $totalUsers - $admins - $creators;

        return $this->json([
            'success' => true,
            'stats' => [
                'totalUsers' => $totalUsers,
                'admins' => $admins,
                'creators' => $creators,
                'regularUsers' => $regularUsers
            ]
        ]);
    }
}
