<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class BootstrapSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_health_endpoint_responds(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_sanctum_authenticates_a_bearer_token_using_sqlite(): void
    {
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());

        Route::get('/_test/sanctum', fn (Request $request) => [
            'id' => $request->user()->id,
        ])->middleware('auth:sanctum');

        $this->getJson('/_test/sanctum')->assertUnauthorized();

        $user = User::factory()->create();
        $token = $user->createToken('bootstrap-smoke-test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/_test/sanctum')
            ->assertOk()
            ->assertExactJson(['id' => $user->id]);
    }
}
