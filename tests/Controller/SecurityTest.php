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
class SecurityTest extends WebTestCase
{
    private const PASSWORD = 'correct horse battery';

    /** @var Client */
    private $client;

    /** @var Connection */
    private $db;

    /** @var string */
    private $prefix;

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

    public function testAnyoneCanReadTheApi()
    {
        $id = $this->createArticle();

        $this->client->request('GET', '/api/articles');
        $this->assertStatus(200);
        $this->client->request('GET', '/api/article/'.$id);
        $this->assertStatus(200);
    }

    /**
     * @dataProvider apiWrites
     */
    public function testApiWritesNeedAnAdmin(string $method, bool $needsId, int $adminStatus)
    {
        $id = $this->createArticle();
        $url = '/api/article'.($needsId ? '/'.$id : '');
        $user = $this->createUser('user', []);
        $admin = $this->createUser('admin', ['ROLE_ADMIN']);

        $this->callApi($method, $url);
        $this->assertStatus(401);
        $this->callApi($method, $url, $user, 'wrong password');
        $this->assertStatus(401);
        $this->callApi($method, $url, $user);
        $this->assertStatus(403);
        self::assertSame(1, $this->countArticles());

        $this->callApi($method, $url, $admin);
        $this->assertStatus($adminStatus);
    }

    public function apiWrites(): array
    {
        return [
            'create' => ['POST', false, 201],
            'update' => ['PATCH', true, 200],
            'delete' => ['DELETE', true, 204],
        ];
    }

    public function testAdminSessionDoesNotAuthorizeApiWrites()
    {
        $id = $this->createArticle();
        $this->logIn($this->createUser('admin', ['ROLE_ADMIN']));

        $this->callApi('DELETE', '/api/article/'.$id);

        $this->assertStatus(401);
        self::assertSame(1, $this->countArticles());
    }

    public function testRegisteredUserCanLogInButIsNotAdmin()
    {
        $crawler = $this->client->request('GET', '/registration');
        $this->client->submit($crawler->filter('form')->form([
            'user[username]' => $this->prefix.'joe',
            'user[email]' => $this->prefix.'joe@example.com',
            'user[plainPassword][first]' => self::PASSWORD,
            'user[plainPassword][second]' => self::PASSWORD,
        ]));
        $this->assertStatus(302);

        $this->logIn($this->prefix.'joe');

        $this->client->request('GET', '/admin/blog');
        $this->assertStatus(403);
    }

    public function testAdminCanLogIn()
    {
        $this->logIn($this->createUser('admin', ['ROLE_ADMIN']));

        $this->client->request('GET', '/admin/blog');
        $this->assertStatus(200);
    }

    public function testArticleIsOnlyDeletedByPostWithToken()
    {
        $id = $this->createArticle();
        $this->logIn($this->createUser('admin', ['ROLE_ADMIN']));

        $this->client->request('GET', '/admin/article/delete/'.$id);
        $this->assertStatus(405);
        $this->client->request('POST', '/admin/article/delete/'.$id);
        $this->assertStatus(403);
        self::assertSame(1, $this->countArticles());

        $crawler = $this->client->request('GET', '/admin/blog/'.$id);
        $this->client->submit($crawler->selectButton('Видалити')->form());
        $this->assertStatus(302);
        self::assertSame(0, $this->countArticles());
    }

    public function testBasketOnlyChangesByPostWithToken()
    {
        $id = $this->createProduct();

        $this->client->request('GET', '/basket/'.$id);
        $this->assertStatus(405);
        $this->client->request('POST', '/basket/'.$id);
        $this->assertStatus(403);

        $crawler = $this->client->request('GET', '/products/'.$id);
        $this->client->submit($crawler->selectButton('В корзину')->form());
        $this->assertStatus(302);
        $crawler = $this->client->request('GET', '/basket');
        self::assertContains($this->prefix, $this->client->getResponse()->getContent());

        $this->client->request('GET', '/basket/delete/'.$id);
        $this->assertStatus(405);
        $this->client->request('POST', '/basket/delete/'.$id);
        $this->assertStatus(403);

        $this->client->submit($crawler->selectButton('Видалити')->form());
        $this->assertStatus(302);
        $this->client->request('GET', '/basket');
        self::assertNotContains($this->prefix, $this->client->getResponse()->getContent());
    }

    private function assertStatus(int $expected)
    {
        self::assertSame($expected, $this->client->getResponse()->getStatusCode());
    }

    private function callApi(string $method, string $url, string $username = null, string $password = self::PASSWORD)
    {
        $server = ['CONTENT_TYPE' => 'application/json'];
        if (null !== $username) {
            $server += ['PHP_AUTH_USER' => $username, 'PHP_AUTH_PW' => $password];
        }

        $this->client->request($method, $url, [], [], $server, json_encode([
            'name' => $this->prefix.'api',
            'text' => 'text',
            'author' => 'author',
        ]));
    }

    private function logIn(string $username)
    {
        $crawler = $this->client->request('GET', '/login');
        $this->client->submit($crawler->filter('form')->form([
            '_username' => $username,
            '_password' => self::PASSWORD,
        ]));
        $this->assertStatus(302);
        self::assertStringEndsNotWith('/login', $this->client->getResponse()->headers->get('Location'));
    }

    private function createUser(string $name, array $roles): string
    {
        $user = new User();
        $user->setUserName($this->prefix.$name);
        $user->setEmail($this->prefix.$name.'@example.com');
        $user->setRoles($roles);
        $user->setPassword(password_hash(self::PASSWORD, PASSWORD_BCRYPT, ['cost' => 4]));
        $this->save($user);

        return $user->getUserName();
    }

    private function createArticle(): int
    {
        $article = new Article();
        $article->setName($this->prefix.'article')->setText('text')->setAuthor('author');
        $this->save($article);

        return $article->getId();
    }

    private function createProduct(): int
    {
        $this->db->insert('product_category', ['name' => $this->prefix.'category']);
        $this->db->insert('product', [
            'category_id' => $this->db->lastInsertId(),
            'name' => $this->prefix.'product',
            'price' => 100,
            'description' => 'description',
            'update_at' => '2018-08-01 00:00:00',
        ]);
        $id = (int) $this->db->lastInsertId();
        $this->db->insert('product_image', ['product_id' => $id, 'path' => '/productImg/bike1.jpeg']);

        return $id;
    }

    private function countArticles(): int
    {
        return (int) $this->db->fetchColumn('SELECT COUNT(*) FROM article WHERE name LIKE ?', [$this->prefix.'%']);
    }

    private function save($entity)
    {
        $em = $this->client->getContainer()->get('doctrine')->getManager();
        $em->persist($entity);
        $em->flush();
    }
}
