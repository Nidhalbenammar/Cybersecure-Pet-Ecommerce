<?php

namespace App\Command;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:seed-catalog', description: 'Create starter categories for NiyamaPetSafe')]
final class SeedCatalogCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CategoryRepository $categoryRepository,
    ) {
        parent::__construct();
    }

    protected function execute(\Symfony\Component\Console\Input\InputInterface $input, \Symfony\Component\Console\Output\OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $categories = [
            ['Dog food', 'dog-food', 'dog', 'Kibble, wet food and treats for dogs.'],
            ['Cat food', 'cat-food', 'cat', 'Kibble, wet food and treats for cats.'],
            ['Dog accessories', 'dog-accessories', 'dog', 'Leashes, harnesses, collars and bowls.'],
            ['Cat accessories', 'cat-accessories', 'cat', 'Trees, litter, bowls and collars.'],
            ['Toys', 'toys', 'both', 'Play and enrichment for dogs and cats.'],
            ['Hygiene & care', 'hygiene-care', 'both', 'Shampoo, brushes and health care.'],
        ];

        $created = 0;
        foreach ($categories as [$name, $slug, $animalType, $description]) {
            if ($this->categoryRepository->findOneBy(['slug' => $slug])) {
                continue;
            }

            $category = new Category();
            $category->setName($name);
            $category->setSlug($slug);
            $category->setAnimalType($animalType);
            $category->setDescription($description);
            $category->setIsActive(true);
            $this->entityManager->persist($category);
            ++$created;
        }

        $this->entityManager->flush();
        $io->success(sprintf('%d categor%s created.', $created, $created === 1 ? 'y' : 'ies'));

        return Command::SUCCESS;
    }
}
