<?php

namespace App\Tests;

class ArticleDateTest extends DatabaseTestCase
{
    public function testEditingChangesTheDate()
    {
        $id = $this->createArticle();
        $admin = $this->createUser('admin', ['ROLE_ADMIN']);

        $this->makeOld($id);
        $this->callApi('PATCH', '/api/article/'.$id, $admin, self::PASSWORD, ['text' => 'from the API']);
        $this->assertStatus(200);
        self::assertNotSame('2018', $this->getYear($id));

        $this->makeOld($id);
        $this->logIn($admin);
        $crawler = $this->client->request('GET', '/admin/article/update/'.$id);
        $this->client->submit($crawler->selectButton('Зберегти')->form(['article[text]' => 'from the form']));
        $this->assertStatus(302);
        self::assertNotSame('2018', $this->getYear($id));
    }

    private function makeOld(int $id)
    {
        $this->db->update('article', ['update_at' => '2018-08-01 00:00:00'], ['id' => $id]);
    }

    private function getYear(int $id): string
    {
        return substr($this->db->fetchColumn('SELECT update_at FROM article WHERE id = ?', [$id]), 0, 4);
    }
}
