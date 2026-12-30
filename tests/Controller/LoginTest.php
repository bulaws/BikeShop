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

    public function testLoginPageLinksToRegistration()
    {
        $crawler = $this->client->request('GET', '/login');
        $this->client->click($crawler->selectLink('Register')->link());

        $this->assertStatus(200);
        self::assertSame('/registration', $this->client->getRequest()->getPathInfo());
    }
}
