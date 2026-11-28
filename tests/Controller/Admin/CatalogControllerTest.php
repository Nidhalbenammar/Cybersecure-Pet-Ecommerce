<?php

namespace App\Tests\Controller\Admin;

use App\Entity\Category;
use App\Entity\Product;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class CatalogControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;
    private array $databaseUrlState;
    private int $categoryId;

    protected static function getKernelClass(): string
    {
        return \App\Kernel::class;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->databaseUrlState = [
            'server' => $_SERVER['DATABASE_URL'] ?? null,
            'serverExists' => array_key_exists('DATABASE_URL', $_SERVER),
            'env' => $_ENV['DATABASE_URL'] ?? null,
            'envExists' => array_key_exists('DATABASE_URL', $_ENV),
            'process' => getenv('DATABASE_URL'),
        ];
        $_SERVER['DATABASE_URL'] = $_ENV['DATABASE_URL'] = 'sqlite:///:memory:';
        putenv('DATABASE_URL=sqlite:///:memory:');

        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->entityManager = static::getContainer()->get('doctrine')->getManager();

        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $this->entityManager->getConfiguration()->setUseSchemaEditorApi(true);
        (new SchemaTool($this->entityManager))->createSchema($metadata);

        $category = new Category();
        $category->setName('Smoke Test Category');
        $category->setSlug('smoke-test-category');
        $category->setAnimalType('both');
        $this->entityManager->persist($category);
        $this->entityManager->flush();
        $this->categoryId = $category->getId();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        if ($this->databaseUrlState['serverExists']) {
            $_SERVER['DATABASE_URL'] = $this->databaseUrlState['server'];
        } else {
            unset($_SERVER['DATABASE_URL']);
        }

        if ($this->databaseUrlState['envExists']) {
            $_ENV['DATABASE_URL'] = $this->databaseUrlState['env'];
        } else {
            unset($_ENV['DATABASE_URL']);
        }

        putenv($this->databaseUrlState['process'] === false
            ? 'DATABASE_URL'
            : 'DATABASE_URL='.$this->databaseUrlState['process']);
    }

    public function testProductCanBeCreatedWithoutOptionalFields(): void
    {
        $crawler = $this->client->request('GET', '/admin/product/new');
        $form = $crawler->selectButton('Save product')->form();
        $form['product[name]'] = 'Smoke Test Product';
        $form['product[sku]'] = 'NPS-SMOKE-TEST';
        $form['product[category]'] = (string) $this->categoryId;
        $form['product[animalType]'] = 'both';
        $form['product[price]'] = '10.000';
        $form['product[stock]'] = '1';
        $form['product[compareAtPrice]'] = '';
        $form['product[discountPercent]'] = '';
        $form['product[isPromo]']->untick();
        $form['product[isActive]']->untick();

        $this->client->submit($form);

        self::assertResponseRedirects('/admin/product', 303);

        $product = $this->entityManager->getRepository(Product::class)->findOneBy([
            'sku' => 'NPS-SMOKE-TEST',
        ]);
        self::assertNotNull($product);
        self::assertSame('smoke-test-product', $product->getSlug());
        self::assertNull($product->getCompareAtPrice());
        self::assertNull($product->getDiscountPercent());
        self::assertFalse($product->isPromo());
        self::assertFalse($product->isActive());
    }

    public function testCategoryCanBeCreatedWithGeneratedSlug(): void
    {
        $crawler = $this->client->request('GET', '/admin/category/new');
        $form = $crawler->selectButton('Save category')->form();
        $form['category[name]'] = 'Smoke Test New Category';
        $form['category[animalType]'] = 'cat';
        $form['category[isActive]']->untick();

        $this->client->submit($form);

        self::assertResponseRedirects('/admin/category', 303);

        $category = $this->entityManager->getRepository(Category::class)->findOneBy([
            'name' => 'Smoke Test New Category',
        ]);
        self::assertNotNull($category);
        self::assertSame('smoke-test-new-category', $category->getSlug());
        self::assertFalse($category->isActive());
    }
}
