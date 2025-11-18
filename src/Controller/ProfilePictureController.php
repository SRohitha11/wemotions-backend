<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Doctrine\ORM\EntityManagerInterface;

#[Route('/api/profile')]
class ProfilePictureController extends AbstractController
{
    #[Route('/avatar', name: 'profile_avatar_upload', methods: ['POST'])]
    public function uploadAvatar(Request $request, EntityManagerInterface $entityManager): JsonResponse
    {
        /** @var UploadedFile $file */
        $file = $request->files->get('avatar');
        if (!$file) {
            return $this->json(['success' => false, 'message' => 'No file uploaded'], 400);
        }

        $allowedMimeTypes = ['image/jpeg', 'image/png'];
        if (!in_array($file->getClientMimeType(), $allowedMimeTypes)) {
            return $this->json(['success' => false, 'message' => 'Invalid image type'], 400);
        }

        $user = $this->getUser();
        if (!$user) {
            return $this->json(['success' => false, 'message' => 'Not authenticated'], 401);
        }

        $uploadDir = $this->getParameter('kernel.project_dir') . '/public/uploads/avatars';

        $filename = uniqid() . '.' . $file->guessExtension();

        try {
            $file->move($uploadDir, $filename);
        } catch (FileException $e) {
            return $this->json(['success' => false, 'message' => 'Failed to upload'], 500);
        }

        $user->setAvatarPath('/uploads/avatars/' . $filename);

        $entityManager->persist($user);
        $entityManager->flush();

        return $this->json([
            'success' => true,
            'message' => 'Avatar uploaded successfully',
            'url' => $user->getAvatarPath()
        ]);
    }
}
