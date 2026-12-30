<?php

namespace App\Tests;

class SecurityTest extends DatabaseTestCase
{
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
        $id = $this->createProduct('product', 100, $this->createCategory());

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
}
