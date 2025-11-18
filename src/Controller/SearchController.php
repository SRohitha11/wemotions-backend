<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Post;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/search')]
class SearchController extends AbstractController
{
    #[Route('/users', name: 'search_users', methods: ['GET'])]
    public function searchUsers(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $query = $request->query->get('q', '');
        $limit = $request->query->get('limit', 20);

        if (strlen($query) < 2) {
            return $this->json(['success' => false, 'message' => 'Query must be at least 2 characters'], 400);
        }

        $users = $em->getRepository(User::class)->createQueryBuilder('u')
            ->where('u.email LIKE :query')
            ->setParameter('query', '%' . $query . '%')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        $usersData = [];
        foreach ($users as $user) {
            $usersData[] = [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'avatar' => $user->getAvatarPath(),
                'isActive' => $user->getIsActive()
            ];
        }

        return $this->json([
            'success' => true,
            'query' => $query,
            'count' => count($usersData),
            'users' => $usersData
        ]);
    }

    #[Route('/posts', name: 'search_posts', methods: ['GET'])]
    public function searchPosts(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $query = $request->query->get('q', '');
        $limit = $request->query->get('limit', 20);
        $offset = $request->query->get('offset', 0);

        if (strlen($query) < 2) {
            return $this->json(['success' => false, 'message' => 'Query must be at least 2 characters'], 400);
        }

        $posts = $em->getRepository(Post::class)->createQueryBuilder('p')
            ->where('p.content LIKE :query')
            ->setParameter('query', '%' . $query . '%')
            ->orderBy('p.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();

        $postsData = [];
        foreach ($posts as $post) {
            $postsData[] = [
                'id' => $post->getId(),
                'content' => $post->getContent(),
                'imageUrl' => $post->getImageUrl(),
                'likesCount' => $post->getLikesCount(),
                'commentsCount' => $post->getCommentsCount(),
                'user' => [
                    'id' => $post->getUser()->getId(),
                    'email' => $post->getUser()->getEmail(),
                    'avatar' => $post->getUser()->getAvatarPath()
                ],
                'createdAt' => $post->getCreatedAt()->format('Y-m-d H:i:s')
            ];
        }

        return $this->json([
            'success' => true,
            'query' => $query,
            'count' => count($postsData),
            'posts' => $postsData
        ]);
    }

    #[Route('', name: 'search_all', methods: ['GET'])]
    public function searchAll(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $query = $request->query->get('q', '');
        $limit = $request->query->get('limit', 10);

        if (strlen($query) < 2) {
            return $this->json(['success' => false, 'message' => 'Query must be at least 2 characters'], 400);
        }

        // Search users
        $users = $em->getRepository(User::class)->createQueryBuilder('u')
            ->where('u.email LIKE :query')
            ->setParameter('query', '%' . $query . '%')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        // Search posts
        $posts = $em->getRepository(Post::class)->createQueryBuilder('p')
            ->where('p.content LIKE :query')
            ->setParameter('query', '%' . $query . '%')
            ->orderBy('p.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        $usersData = [];
        foreach ($users as $user) {
            $usersData[] = [
                'type' => 'user',
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'avatar' => $user->getAvatarPath()
            ];
        }

        $postsData = [];
        foreach ($posts as $post) {
            $postsData[] = [
                'type' => 'post',
                'id' => $post->getId(),
                'content' => $post->getContent(),
                'likesCount' => $post->getLikesCount(),
                'user' => [
                    'id' => $post->getUser()->getId(),
                    'email' => $post->getUser()->getEmail()
                ]
            ];
        }

        $results = array_merge($usersData, $postsData);

        return $this->json([
            'success' => true,
            'query' => $query,
            'count' => count($results),
            'results' => $results
        ]);
    }
}

