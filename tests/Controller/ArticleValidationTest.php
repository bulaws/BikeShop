<?php

namespace App\Tests;

class ArticleValidationTest extends DatabaseTestCase
{
    /**
     * @dataProvider invalidArticles
     */
    public function testApiRejectsInvalidArticle(array $data)
    {
        $before = $this->db->fetchColumn('SELECT COUNT(*) FROM article');

        $this->callApi('POST', '/api/article', $this->createUser('admin', ['ROLE_ADMIN']), self::PASSWORD, $data);

        $this->assertStatus(400);
        self::assertSame($before, $this->db->fetchColumn('SELECT COUNT(*) FROM article'));
    }

    public function invalidArticles(): array
    {
        return [
            'nothing sent' => [[]],
            'missing field' => [['name' => 'test_x', 'text' => 'text']],
            'blank field' => [['name' => 'test_x', 'text' => '', 'author' => 'author']],
            'wrong type' => [['name' => ['test_x'], 'text' => 'text', 'author' => 'author']],
            'name too long' => [['name' => str_repeat('x', 256), 'text' => 'text', 'author' => 'author']],
        ];
    }

    public function testApiNamesTheInvalidField()
    {
        $this->callApi('POST', '/api/article', $this->createUser('admin', ['ROLE_ADMIN']), self::PASSWORD, ['text' => 'text', 'author' => 'author']);

        $body = json_decode($this->client->getResponse()->getContent(), true);
        self::assertSame(['name'], array_column($body['violations'], 'propertyPath'));
    }

    public function testApiRejectsDuplicateName()
    {
        $this->createArticle();

        $this->callApi('POST', '/api/article', $this->createUser('admin', ['ROLE_ADMIN']), self::PASSWORD, [
            'name' => $this->prefix.'article', 'text' => 'text', 'author' => 'author',
        ]);

        $this->assertStatus(400);
        self::assertSame(1, $this->countArticles());
    }

    public function testPatchKeepsFieldsThatWereNotSent()
    {
        $id = $this->createArticle();
        $admin = $this->createUser('admin', ['ROLE_ADMIN']);

        $this->callApi('PATCH', '/api/article/'.$id, $admin, self::PASSWORD, ['text' => 'new text']);
        $this->assertStatus(200);
        $this->callApi('PATCH', '/api/article/'.$id, $admin, self::PASSWORD, ['text' => '']);
        $this->assertStatus(400);

        self::assertSame(
            ['name' => $this->prefix.'article', 'text' => 'new text', 'author' => 'author'],
            $this->db->fetchAssoc('SELECT name, text, author FROM article WHERE id = ?', [$id])
        );
    }

    public function testAdminFormShowsErrorsForBlankFields()
    {
        $this->logIn($this->createUser('admin', ['ROLE_ADMIN']));

        $crawler = $this->client->request('GET', '/admin/article/create');
        $crawler = $this->client->submit($crawler->selectButton('Зберегти')->form());

        $this->assertStatus(200);
        self::assertSame(3, substr_count($crawler->filter('form')->text(), 'This value should not be blank.'));
    }
}
