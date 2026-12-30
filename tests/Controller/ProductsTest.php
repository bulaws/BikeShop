<?php

namespace App\Tests;

use App\Entity\Product;

class ProductsTest extends DatabaseTestCase
{
    public function testUpdateDateCanBeSet()
    {
        $date = new \DateTime('2018-08-01');

        self::assertSame($date, (new Product())->setUpdateAt($date)->getUpdateAt());
    }

    public function testListShowsProductsWithoutImage()
    {
        $this->createProduct('no image', 100, null, false);

        $this->client->request('GET', '/products');
        $this->assertStatus(200);
        $this->assertListed(['no image']);

        $this->filter(['filter[search]' => $this->prefix]);
        $this->assertListed(['no image']);
    }

    public function testCategoryShowsAllItsProducts()
    {
        $category = $this->createCategory();
        $names = ['p1', 'p2', 'p3', 'p4', 'p5', 'p6', 'p7'];
        foreach ($names as $name) {
            $this->createProduct($name, 100, $category);
        }

        $this->client->request('GET', '/products-category/'.$category);

        $this->assertStatus(200);
        $this->assertListed($names);
    }

    public function testProductWithoutCategoryOrImageWorks()
    {
        $id = $this->createProduct('bare', 100, null, false);

        $crawler = $this->client->request('GET', '/products/'.$id);
        $this->assertStatus(200);

        $this->client->submit($crawler->selectButton('В корзину')->form());
        $this->client->request('GET', '/basket');
        $this->assertStatus(200);
        $this->assertListed(['bare']);
    }

    public function testEmptyCategoryShowsEmptyList()
    {
        $id = $this->createCategory();

        $this->client->request('GET', '/products-category/'.$id);
        $this->assertStatus(200);
        self::assertContains('Товарiв не знайдено', $this->client->getResponse()->getContent());

        $this->client->request('GET', '/products-category/'.($id + 1000000));
        $this->assertStatus(404);
    }

    public function testBasketSkipsDeletedProducts()
    {
        foreach (['kept', 'deleted'] as $name) {
            $crawler = $this->client->request('GET', '/products/'.$this->createProduct($name, 100, null, false));
            $this->client->submit($crawler->selectButton('В корзину')->form());
        }
        $this->db->delete('product', ['name' => $this->prefix.'deleted']);

        $crawler = $this->client->request('GET', '/basket');

        $this->assertStatus(200);
        self::assertCount(1, $crawler->filter('#products tbody tr'));
        $this->assertListed(['kept']);
    }

    public function testPriceFilterUsesDecimals()
    {
        $this->createProduct('cheap', 10.20);
        $this->createProduct('middle', 10.60);
        $this->createProduct('expensive', 11.50);

        $this->filter(['filter[search]' => $this->prefix, 'filter[priceFrom]' => '10.50', 'filter[priceTo]' => '11,40']);

        $this->assertStatus(200);
        $this->assertListed(['middle']);
        $this->assertNotListed(['cheap', 'expensive']);
    }

    public function testPriceFilterShowsErrorForText()
    {
        $this->filter(['filter[priceFrom]' => 'abc']);

        $this->assertStatus(200);
        self::assertContains('This value is not valid.', $this->client->getResponse()->getContent());
    }

    private function filter(array $values)
    {
        $crawler = $this->client->request('GET', '/products');
        $this->client->submit($crawler->selectButton('Знайти')->form($values));
    }

    private function assertListed(array $names)
    {
        foreach ($names as $name) {
            self::assertContains($this->prefix.$name.' </a>', $this->client->getResponse()->getContent());
        }
    }

    private function assertNotListed(array $names)
    {
        foreach ($names as $name) {
            self::assertNotContains($this->prefix.$name.' </a>', $this->client->getResponse()->getContent());
        }
    }
}
