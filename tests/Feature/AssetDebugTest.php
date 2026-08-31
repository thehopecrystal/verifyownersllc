<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Database\Seeders\DatabaseSeeder;

class AssetDebugTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class]);
    }

    public function test_debug(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Asset Owner',
            'username' => 'assetowner',
            'email' => 'assetowner@example.com',
            'phone' => '08022222222',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'terms' => '1',
        ]);

        $token = $response->json('token');
        $headers = ['Authorization' => 'Bearer ' . $token];
        $user = User::where('email', 'assetowner@example.com')->first();

        // Verify email
        $this->postJson('/api/v1/auth/email/verify/' . $user->id . '/' . sha1($user->getEmailForVerification()), [], $headers)
            ->assertOk();

        echo "\nUser kyc_status after verify: " . $user->fresh()->kyc_status . "\n";
        echo "User isKycVerified: " . ($user->fresh()->isKycVerified() ? 'YES' : 'NO') . "\n";

        // Set KYC to verified
        $user->forceFill(['kyc_status' => 'verified'])->save();
        echo "User kyc_status after forceFill: " . $user->fresh()->kyc_status . "\n";
        echo "User isKycVerified: " . ($user->fresh()->isKycVerified() ? 'YES' : 'NO') . "\n";

        // Now try asset creation
        $resp = $this->postJson('/api/v1/assets/electronics', [
            'title' => 'iPhone 15 Pro', 'device_type' => 'smartphone',
            'brand' => 'Apple', 'model' => 'iPhone 15 Pro', 'imei' => '356789105012345',
        ], $headers);
        
        echo "Asset creation status: " . $resp->status() . "\n";
        if ($resp->status() !== 201) {
            echo "Response: " . json_encode($resp->json()) . "\n";
            if ($resp->exception) {
                echo "Exception: " . get_class($resp->exception) . ": " . $resp->exception->getMessage() . "\n";
                echo "File: " . $resp->exception->getFile() . ":" . $resp->exception->getLine() . "\n";
            }
        }

        // Check routes
        echo "\n--- Route check ---\n";
        $routes = \Illuminate\Support\Facades\Route::getRoutes();
        $route = $routes->getByAction('App\\Http\\Controllers\\Api\\AssetController@storeElectronics');
        if ($route) {
            echo "Route found. Middleware: " . json_encode($route->middleware()) . "\n";
        } else {
            echo "Route NOT found!\n";
        }

        $this->assertTrue(true);
    }
}
