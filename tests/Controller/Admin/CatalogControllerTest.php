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

    public function testProductCatalogCanFilterByCategory(): void
    {
        $category = $this->entityManager->getRepository(Category::class)->find($this->categoryId);
        self::assertInstanceOf(Category::class, $category);
        $this->createCatalogProduct('Catalog Match', 'NPS-CATALOG-MATCH', '10.000', $category);
        $this->createCatalogProduct('Catalog Other', 'NPS-CATALOG-OTHER', '12.000', $category);

        $otherCategory = new Category();
        $otherCategory->setName('Other Catalog Category');
        $otherCategory->setSlug('other-catalog-category');
        $otherCategory->setAnimalType('both');
        $this->entityManager->persist($otherCategory);
        $this->createCatalogProduct('Catalog Match Other Category', 'NPS-CATALOG-OTHER-CATEGORY', '15.000', $otherCategory);
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/products?category='.$this->categoryId);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h2#catalog-category-'.$this->categoryId, 'Smoke Test Category');
        $productNames = $crawler->filter('.product-card-title')->each(
            static fn ($node): string => $node->text(),
        );
        self::assertSame(['Catalog Match', 'Catalog Other'], $productNames);
    }

    public function testAllCategoriesAndClearResetCatalogFilters(): void
    {
        $category = $this->entityManager->getRepository(Category::class)->find($this->categoryId);
        self::assertInstanceOf(Category::class, $category);
        $this->createCatalogProduct('Catalog One', 'NPS-CATALOG-ONE', '10.000', $category);

        $otherCategory = new Category();
        $otherCategory->setName('Other Catalog Category');
        $otherCategory->setSlug('other-catalog-category');
        $otherCategory->setAnimalType('both');
        $this->entityManager->persist($otherCategory);
        $this->createCatalogProduct('Catalog Two', 'NPS-CATALOG-TWO', '20.000', $otherCategory);
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/products?category=&sort=price_asc');
        self::assertResponseIsSuccessful();
        self::assertSame('All categories', $crawler->filter('#catalog-category option[selected]')->text());
        self::assertCount(2, $crawler->filter('.product-card-title'));

        $crawler = $this->client->request('GET', '/products?category='.$this->categoryId.'&sort=price_desc');
        self::assertResponseIsSuccessful();
        $crawler = $this->client->click($crawler->selectLink('Clear')->link());

        self::assertResponseIsSuccessful();
        self::assertSame('All categories', $crawler->filter('#catalog-category option[selected]')->text());
        self::assertSame('Default', $crawler->filter('#catalog-sort option[selected]')->text());
        self::assertCount(2, $crawler->filter('.product-card-title'));
    }

    public function testProductCatalogCanSortByPriceInBothDirections(): void
    {
        $category = $this->entityManager->getRepository(Category::class)->find($this->categoryId);
        self::assertInstanceOf(Category::class, $category);
        $this->createCatalogProduct('Catalog Expensive', 'NPS-CATALOG-EXPENSIVE', '20.000', $category);
        $this->createCatalogProduct('Catalog Cheap', 'NPS-CATALOG-CHEAP', '5.000', $category);
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/products?sort=price_asc');
        $ascendingNames = $crawler->filter('.product-card-title')->each(
            static fn ($node): string => $node->text(),
        );
        self::assertSame(['Catalog Cheap', 'Catalog Expensive'], $ascendingNames);

        $crawler = $this->client->request('GET', '/products?sort=price_desc');
        $descendingNames = $crawler->filter('.product-card-title')->each(
            static fn ($node): string => $node->text(),
        );
        self::assertSame(['Catalog Expensive', 'Catalog Cheap'], $descendingNames);
    }

    public function testProductDetailsPageShowsInformationAndPromoDiscount(): void
    {
        $category = $this->entityManager->getRepository(Category::class)->find($this->categoryId);
        self::assertInstanceOf(Category::class, $category);
        $product = $this->createCatalogProduct('Catalog Promo', 'NPS-CATALOG-PROMO', '15.000', $category);
        $product->setShortDescription('A useful catalog promotion.');
        $product->setDescription('Full product description.');
        $product->setIsPromo(true);
        $product->setDiscountPercent(25);
        $product->setCompareAtPrice('20.000');
        $product->setAnimalType('dog');
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/products');
        self::assertSelectorTextContains('.product-promo-badge', '-25%');
        $crawler = $this->client->click($crawler->selectLink('View details')->link());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Catalog Promo');
        self::assertSelectorTextContains('.product-details-promo', '-25%');
        self::assertSelectorTextContains('.product-details-description', 'Full product description.');
        self::assertSelectorTextContains('.product-details-facts', 'Dogs');
    }

    private function createCatalogProduct(string $name, string $sku, string $price, Category $category): Product
    {
        $product = new Product();
        $product->setName($name);
        $product->setSlug(strtolower(str_replace(' ', '-', $name)));
        $product->setSku($sku);
        $product->setPrice($price);
        $product->setCategory($category);

        $this->entityManager->persist($product);

        return $product;
    }
}
