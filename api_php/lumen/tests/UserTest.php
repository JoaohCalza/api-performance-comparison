<?php

namespace Tests;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Lumen\Testing\DatabaseMigrations;

class UserTest extends TestCase
{
    use DatabaseMigrations;

    private function createUser(string $login = 'maria'): User
    {
        return User::create([
            'name'     => 'Maria',
            'email'    => "$login@email.com",
            'user'     => $login,
            'password' => password_hash('123456', PASSWORD_DEFAULT),
        ]);
    }

    public static function invalidIds(): array
    {
        return [['abc'], ['1a'], ['-1'], ['99999999999'], ['999']];
    }

    /** @dataProvider invalidIds */
    public function test_invalid_or_unknown_id_returns_404(string $id)
    {
        foreach (['GET', 'PUT', 'DELETE'] as $method) {
            $this->json($method, "/users/$id")
                ->seeStatusCode(404)
                ->seeJsonEquals(['error' => 'Not found']);
        }
    }

    public function test_malformed_id_never_reaches_the_database()
    {
        DB::enableQueryLog();
        $this->get('/users/abc');
        $this->get('/users/99999999999');

        $this->assertSame([], DB::getQueryLog());
    }

    public function test_crud()
    {
        $this->json('POST', '/users', [
            'name' => 'João', 'email' => 'joao@email.com', 'user' => 'joao', 'password' => '123456',
        ])->seeStatusCode(201)->seeJson(['user' => 'joao']);
        $this->assertStringNotContainsString('password', $this->response->getContent());
        $this->assertTrue(password_verify('123456', User::find(1)->password));

        $this->json('PUT', '/users/1', ['name' => 'João H'])->seeStatusCode(200)->seeJson(['name' => 'João H']);
        $this->json('GET', '/users')->seeStatusCode(200);
        $this->json('DELETE', '/users/1')->seeStatusCode(200);
        $this->json('GET', '/users/1')->seeStatusCode(404);
    }

    public function test_invalid_fields_return_422()
    {
        $this->createUser('ana');
        $user = $this->createUser();

        $this->json('POST', '/users', [
            'name' => ['x'], 'email' => 'x@email.com', 'user' => 'x', 'password' => 123456,
        ])->seeStatusCode(422);

        foreach ([['name' => null], ['email' => 'ana@email.com'], ['user' => 'ana']] as $body) {
            $this->json('PUT', "/users/{$user->id}", $body)->seeStatusCode(422);
        }
    }
}
