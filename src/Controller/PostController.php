<?php

namespace App\Controller;

use App\Entity\Post;
use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/posts')]
class PostController extends AbstractController
{
    #[Route('', name: 'post_create', methods: ['POST'])]
    public function createPost(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $user = $this->getUser();
        $data = json_decode($request->getContent(), true);

        if (empty($data['content'])) {
            return $this->json(['success' => false, 'message' => 'Content is required'], 400);
        }

        $post = new Post();
        $post->setUser($user);
        $post->setContent($data['content']);
        $post->setImageUrl($data['imageUrl'] ?? null);
        $post->setCreatedAt(new \DateTime());
        $post->setUpdatedAt(new \DateTime());

        $em->persist($post);
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Post created successfully',
            'post_id' => $post->getId(),
            'content' => $post->getContent(),
            'createdAt' => $post->getCreatedAt()->format('Y-m-d H:i:s')
        ], 201);
    }

    // IMPORTANT: Put these BEFORE the {postId} route
    #[Route('/my-posts', name: 'user_posts', methods: ['GET'])]
    public function getUserPosts(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $user = $this->getUser();
        $limit = $request->query->get('limit', 20);
        $offset = $request->query->get('offset', 0);

        $posts = $em->getRepository(Post::class)->findUserPosts($user, $limit, $offset);

        $postsData = [];
        foreach ($posts as $post) {
            $postsData[] = [
                'id' => $post->getId(),
                'content' => $post->getContent(),
                'imageUrl' => $post->getImageUrl(),
                'likesCount' => $post->getLikesCount(),
                'commentsCount' => $post->getCommentsCount(),
                'sharesCount' => $post->getSharesCount(),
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
            'count' => count($postsData),
            'posts' => $postsData
        ]);
    }

    #[Route('/feed', name: 'feed', methods: ['GET'])]
    public function getFeed(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $user = $this->getUser();
        $limit = $request->query->get('limit', 20);
        $offset = $request->query->get('offset', 0);

        $posts = $em->getRepository(Post::class)->findFeedPosts($user, $limit, $offset);

        $postsData = [];
        foreach ($posts as $post) {
            $postsData[] = [
                'id' => $post->getId(),
                'content' => $post->getContent(),
                'imageUrl' => $post->getImageUrl(),
                'likesCount' => $post->getLikesCount(),
                'commentsCount' => $post->getCommentsCount(),
                'sharesCount' => $post->getSharesCount(),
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
            'count' => count($postsData),
            'posts' => $postsData
        ]);
    }

    // Generic {postId} routes come LAST
    #[Route('/{postId<\d+>}', name: 'post_get', methods: ['GET'])]
    public function getPost(int $postId, EntityManagerInterface $em): JsonResponse
    {
        $post = $em->getRepository(Post::class)->find($postId);

        if (!$post) {
            return $this->json(['success' => false, 'message' => 'Post not found'], 404);
        }

        return $this->json([
            'success' => true,
            'post' => [
                'id' => $post->getId(),
                'content' => $post->getContent(),
                'imageUrl' => $post->getImageUrl(),
                'likesCount' => $post->getLikesCount(),
                'commentsCount' => $post->getCommentsCount(),
                'sharesCount' => $post->getSharesCount(),
                'user' => [
                    'id' => $post->getUser()->getId(),
                    'email' => $post->getUser()->getEmail(),
                    'avatar' => $post->getUser()->getAvatarPath()
                ],
                'createdAt' => $post->getCreatedAt()->format('Y-m-d H:i:s'),
                'updatedAt' => $post->getUpdatedAt()->format('Y-m-d H:i:s')
            ]
        ]);
    }

    #[Route('/{postId<\d+>}', name: 'post_update', methods: ['PUT'])]
    public function updatePost(int $postId, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $user = $this->getUser();
        $post = $em->getRepository(Post::class)->find($postId);

        if (!$post) {
            return $this->json(['success' => false, 'message' => 'Post not found'], 404);
        }

        if ($post->getUser()->getId() !== $user->getId()) {
            return $this->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $data = json_decode($request->getContent(), true);

        if (!empty($data['content'])) {
            $post->setContent($data['content']);
        }

        if (isset($data['imageUrl'])) {
            $post->setImageUrl($data['imageUrl']);
        }

        $post->setUpdatedAt(new \DateTime());
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Post updated successfully',
            'post_id' => $post->getId()
        ]);
    }

    #[Route('/{postId<\d+>}', name: 'post_delete', methods: ['DELETE'])]
    public function deletePost(int $postId, EntityManagerInterface $em): JsonResponse
    {
        $user = $this->getUser();
        $post = $em->getRepository(Post::class)->find($postId);

        if (!$post) {
            return $this->json(['success' => false, 'message' => 'Post not found'], 404);
        }

        if ($post->getUser()->getId() !== $user->getId()) {
            return $this->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $em->remove($post);
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Post deleted successfully'
        ]);
    }
}
