<?php

namespace App\Service;

use Doctrine\ORM\EntityRepository;
use Symfony\Component\String\Slugger\SluggerInterface;

class SlugGenerator
{
    public function __construct(private readonly SluggerInterface $slugger)
    {
    }

    public function unique(string $value, EntityRepository $repository, ?int $ignoreId = null): string
    {
        $base = $this->slugger->slug($value)->lower()->toString();
        if ($base === '') {
            $base = 'item';
        }

        $slug = $base;
        $i = 2;

        while ($existing = $repository->findOneBy(['slug' => $slug])) {
            if ($ignoreId !== null && method_exists($existing, 'getId') && $existing->getId() === $ignoreId) {
                break;
            }
            $slug = $base.'-'.$i;
            ++$i;
        }

        return $slug;
    }
}
