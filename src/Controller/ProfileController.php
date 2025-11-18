<?php

namespace App\Controller;

use App\Entity\Video;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/profile')]
class ProfileController extends AbstractController
{
    #[Route('', name: 'profile_get', methods: ['GET'])]
    public function getProfile(): JsonResponse
    {
        $user = $this->getUser();
        return $this->json([
            'success' => true,
            'data' => [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'avatar' => $user->getAvatarPath(),
                'isActive' => $user->getIsActive(),
                'createdAt' => $user->getCreatedAt()?->format('Y-m-d H:i:s'),
                'updatedAt' => $user->getUpdatedAt()?->format('Y-m-d H:i:s'),
            ],
            'message' => 'Profile fetched',
        ]);
    }

    #[Route('', name: 'profile_update', methods: ['PUT'])]
    public function updateProfile(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $user = $this->getUser();
        $data = json_decode($request->getContent(), true);

        if (!empty($data['email'])) {
            $existingUser = $em->getRepository($user::class)->findOneBy(['email' => $data['email']]);
            if ($existingUser && $existingUser->getId() !== $user->getId()) {
                return $this->json(['success' => false, 'message' => 'Email already taken'], 400);
            }
            $user->setEmail($data['email']);
        }

        $user->setUpdatedAt(new \DateTime());
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Profile updated',
        ]);
    }

    #[Route('', name: 'profile_delete', methods: ['DELETE'])]
    public function deleteProfile(EntityManagerInterface $em): JsonResponse
    {
        $user = $this->getUser();
        $user->setIsActive(false);
        $user->setUpdatedAt(new \DateTime());
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Profile deleted',
        ]);
    }

    #[Route('/avatar', name: 'profile_avatar_upload', methods: ['POST'])]
    public function uploadAvatar(Request $request, EntityManagerInterface $em): JsonResponse
    {
        /** @var UploadedFile $file */
        $file = $request->files->get('avatar');
        if (!$file || !$file->isValid()) {
            return $this->json([
                'success' => false, 
                'message' => 'No valid file uploaded'
            ], 400);
        }

        $allowedMimeTypes = ['image/jpeg', 'image/png'];
        if (!in_array($file->getClientMimeType(), $allowedMimeTypes)) {
            return $this->json(['success' => false, 'message' => 'Invalid image type. Use JPG or PNG'], 400);
        }

        $user = $this->getUser();
        $uploadDir = $this->getParameter('kernel.project_dir') . '/public/uploads/avatars';
        
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $filename = uniqid() . '.' . $file->guessExtension();

        try {
            $file->move($uploadDir, $filename);
        } catch (\Exception $e) {
            return $this->json(['success' => false, 'message' => 'Failed to upload: ' . $e->getMessage()], 500);
        }

        $user->setAvatarPath('/uploads/avatars/' . $filename);
        $user->setUpdatedAt(new \DateTime());

        $em->persist($user);
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Avatar uploaded successfully',
            'url' => $user->getAvatarPath()
        ]);
    }

    #[Route('/video', name: 'video_upload', methods: ['POST'])]
    public function uploadVideo(Request $request, EntityManagerInterface $em): JsonResponse
    {
        /** @var UploadedFile $file */
        $file = $request->files->get('video');
        
        if (!$file || !$file->isValid()) {
            $errorMessage = 'No valid file uploaded';
            if ($file && !$file->isValid()) {
                $errorMessage = $file->getErrorMessage();
            }
            return $this->json([
                'success' => false, 
                'message' => $errorMessage
            ], 400);
        }

        // Get file size safely
        $fileSize = 0;
        try {
            $fileSize = $file->getSize();
        } catch (\Exception $e) {
            return $this->json([
                'success' => false, 
                'message' => 'Cannot determine file size. Please try another file.'
            ], 400);
        }

        // Validate file size (500 MB max)
        $maxSize = 500 * 1024 * 1024;
        if ($fileSize > $maxSize) {
            return $this->json([
                'success' => false, 
                'message' => 'File too large. Max 500 MB. Your file: ' . round($fileSize / 1024 / 1024, 2) . ' MB'
            ], 400);
        }

        // Validate video type
        $allowedMimeTypes = ['video/mp4', 'video/mpeg', 'video/quicktime', 'video/x-msvideo'];
        if (!in_array($file->getClientMimeType(), $allowedMimeTypes)) {
            return $this->json([
                'success' => false, 
                'message' => 'Invalid video type. Allowed: MP4, MOV, AVI. Received: ' . $file->getClientMimeType()
            ], 400);
        }

        $user = $this->getUser();
        $uploadDir = $this->getParameter('kernel.project_dir') . '/public/uploads/videos';
        
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $filename = uniqid() . '_' . $file->getClientOriginalName();

        try {
            $file->move($uploadDir, $filename);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false, 
                'message' => 'Failed to upload video: ' . $e->getMessage()
            ], 500);
        }

        $title = $request->request->get('title', 'Untitled Video');
        $description = $request->request->get('description', '');

        $video = new Video();
        $video->setUser($user);
        $video->setTitle($title);
        $video->setDescription($description);
        $video->setFilePath('/uploads/videos/' . $filename);
        $video->setFileSize($fileSize);
        $video->setStatus('uploaded');
        $video->setCreatedAt(new \DateTime());
        $video->setUpdatedAt(new \DateTime());

        $em->persist($video);
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Video uploaded successfully',
            'video_id' => $video->getId(),
            'url' => $video->getFilePath(),
            'fileSize' => $fileSize,
            'status' => $video->getStatus()
        ]);
    }
}
