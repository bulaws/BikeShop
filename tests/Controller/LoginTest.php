<?php

namespace App\Tests;

class LoginTest extends DatabaseTestCase
{
    public function testWrongPasswordShowsError()
    {
        $user = $this->createUser('joe', []);

        $crawler = $this->client->request('GET', '/login');
        self::assertCount(0, $crawler->filter('.alert-danger'));
        $this->client->submit($crawler->filter('form')->form(['_username' => $user, '_password' => 'wrong']));
        $crawler = $this->client->followRedirect();

        self::assertSame('Invalid credentials.', $crawler->filter('.alert-danger')->text());
        self::assertSame($user, $crawler->filter('#_username')->attr('value'));
    }

    /**
     * @dataProvider blankFields
     */
    public function testRegistrationRejectsBlankFields(array $blank)
    {
        $crawler = $this->client->request('GET', '/registration');
        $crawler = $this->client->submit($crawler->filter('form')->form(array_fill_keys($blank, '') + [
            'user[username]' => $this->prefix.'joe',
            'user[email]' => $this->prefix.'joe@example.com',
            'user[plainPassword][first]' => self::PASSWORD,
            'user[plainPassword][second]' => self::PASSWORD,
        ]));

        $this->assertStatus(200);
        self::assertContains('This value should not be blank.', $crawler->filter('form')->text());
        self::assertSame('0', $this->db->fetchColumn('SELECT COUNT(*) FROM user WHERE email LIKE ? OR user_name LIKE ?', [$this->prefix.'%', $this->prefix.'%']));
    }

    public function blankFields(): array
    {
        return [
            'password' => [['user[plainPassword][first]', 'user[plainPassword][second]']],
            'username' => [['user[username]']],
            'email' => [['user[email]']],
        ];
    }

    public function testLoginPageLinksToRegistration()
    {
        $crawler = $this->client->request('GET', '/login');
        $this->client->click($crawler->selectLink('Register')->link());

        $this->assertStatus(200);
        self::assertSame('/registration', $this->client->getRequest()->getPathInfo());
    }
}
