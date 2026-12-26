<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

class FileUploader
{
    public function __construct(
        private readonly string $uploadsDirectory,
        private readonly SluggerInterface $slugger,
    ) {
    }

    public function upload(UploadedFile $file): string
    {
        if (!is_dir($this->uploadsDirectory)) {
            mkdir($this->uploadsDirectory, 0775, true);
        }

        $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = $this->slugger->slug($originalFilename)->lower()->slice(0, 60)->toString();
        if ($safeFilename === '') {
            $safeFilename = 'event-media';
        }

        $extension = $file->guessExtension() ?: strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            throw new \InvalidArgumentException('Format d\'image non autorisé. Formats acceptés : JPG, PNG, WEBP, GIF.');
        }

        $filename = sprintf('%s-%s.%s', $safeFilename, bin2hex(random_bytes(6)), $extension);
        $file->move($this->uploadsDirectory, $filename);

        return $filename;
    }

    public function remove(?string $filename): void
    {
        if ($filename === null || $filename === '') {
            return;
        }

        $safeName = basename($filename);
        $path = $this->uploadsDirectory . DIRECTORY_SEPARATOR . $safeName;
        if (is_file($path)) {
            @unlink($path);
        }
    }

    public function getUploadsDirectory(): string
    {
        return $this->uploadsDirectory;
    }
}
