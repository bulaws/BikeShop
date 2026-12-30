<?php

namespace App\Tests;

use App\Entity\Article;
use App\Entity\User;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Client;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Needs a migrated database. Removes every row it adds.
 */
abstract class DatabaseTestCase extends WebTestCase
{
    protected const PASSWORD = 'correct horse battery';

    /** @var Client */
    protected $client;

    /** @var Connection */
    protected $db;

    /** @var string */
    protected $prefix;

    protected function setUp()
    {
        $this->client = static::createClient();
        $this->db = $this->client->getContainer()->get('doctrine')->getConnection();
        $this->prefix = uniqid('test_', false);
    }

    protected function tearDown()
    {
        $like = $this->prefix.'%';
        $this->db->executeUpdate('DELETE FROM article WHERE name LIKE ?', [$like]);
        $this->db->executeUpdate('DELETE i FROM product_image i JOIN product p ON p.id = i.product_id WHERE p.name LIKE ?', [$like]);
        $this->db->executeUpdate('DELETE FROM product WHERE name LIKE ?', [$like]);
        $this->db->executeUpdate('DELETE FROM product_category WHERE name LIKE ?', [$like]);
        $this->db->executeUpdate('DELETE FROM user WHERE user_name LIKE ?', [$like]);

        parent::tearDown();
    }

    protected function assertStatus(int $expected)
    {
        self::assertSame($expected, $this->client->getResponse()->getStatusCode());
    }

    protected function callApi(string $method, string $url, string $username = null, string $password = self::PASSWORD, array $data = null)
    {
        $server = ['CONTENT_TYPE' => 'application/json'];
        if (null !== $username) {
            $server += ['PHP_AUTH_USER' => $username, 'PHP_AUTH_PW' => $password];
        }

        $this->client->request($method, $url, [], [], $server, json_encode($data ?? [
            'name' => $this->prefix.'api',
            'text' => 'text',
            'author' => 'author',
        ]));
    }

    protected function logIn(string $username)
    {
        $crawler = $this->client->request('GET', '/login');
        $this->client->submit($crawler->filter('form')->form([
            '_username' => $username,
            '_password' => self::PASSWORD,
        ]));
        $this->assertStatus(302);
        self::assertStringEndsNotWith('/login', $this->client->getResponse()->headers->get('Location'));
    }

    protected function createUser(string $name, array $roles): string
    {
        $user = new User();
        $user->setUserName($this->prefix.$name);
        $user->setEmail($this->prefix.$name.'@example.com');
        $user->setRoles($roles);
        $user->setPassword(password_hash(self::PASSWORD, PASSWORD_BCRYPT, ['cost' => 4]));
        $this->save($user);

        return $user->getUserName();
    }

    protected function createArticle(): int
    {
        $article = new Article();
        $article->setName($this->prefix.'article')->setText('text')->setAuthor('author');
        $this->save($article);

        return $article->getId();
    }

    protected function createCategory(): int
    {
        $this->db->insert('product_category', ['name' => $this->prefix.'category']);

        return (int) $this->db->lastInsertId();
    }

    protected function createProduct(string $name = 'product', float $price = 100, int $categoryId = null, bool $image = true): int
    {
        $this->db->insert('product', [
            'category_id' => $categoryId,
            'name' => $this->prefix.$name,
            'price' => $price,
            'description' => 'description',
            'update_at' => '2018-08-01 00:00:00',
        ]);
        $id = (int) $this->db->lastInsertId();
        if ($image) {
            $this->db->insert('product_image', ['product_id' => $id, 'path' => '/productImg/bike1.jpeg']);
        }

        return $id;
    }

    protected function countArticles(): int
    {
        return (int) $this->db->fetchColumn('SELECT COUNT(*) FROM article WHERE name LIKE ?', [$this->prefix.'%']);
    }

    protected function save($entity)
    {
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        $em->persist($entity);
        $em->flush();
    }
}
