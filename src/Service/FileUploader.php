<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

class FileUploader
{
    public function __construct(
        private readonly string $targetDirectory,
        private readonly SluggerInterface $slugger,
    ) {
    }

    public function upload(UploadedFile $file, string $subdirectory = ''): string
    {
        $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = $this->slugger->slug($originalFilename);
        $extension = $file->guessExtension();
        if ($extension === null) {
            throw new FileException('The uploaded file type could not be determined.');
        }
        $fileName = $safeFilename.'-'.uniqid().'.'.$extension;

        $directory = $this->resolveDirectory($subdirectory);

        try {
            $file->move($directory, $fileName);
        } catch (FileException $exception) {
            throw new FileException('The file could not be uploaded.', 0, $exception);
        }

        return $fileName;
    }

    public function remove(?string $fileName, string $subdirectory = ''): void
    {
        if (!$fileName) {
            return;
        }

        if ($fileName !== basename($fileName)) {
            throw new FileException('The uploaded file name is invalid.');
        }

        $path = $this->resolveDirectory($subdirectory).DIRECTORY_SEPARATOR.$fileName;
        if (is_file($path) && !unlink($path)) {
            throw new FileException(\sprintf('The uploaded file "%s" could not be removed.', $fileName));
        }
    }

    public function getTargetDirectory(): string
    {
        return $this->targetDirectory;
    }

    private function resolveDirectory(string $subdirectory): string
    {
        $directory = rtrim($this->targetDirectory, '/\\');
        if ($subdirectory !== '') {
            $directory .= DIRECTORY_SEPARATOR.$subdirectory;
        }

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new FileException(\sprintf('Directory "%s" could not be created.', $directory));
        }

        return $directory;
    }
}
