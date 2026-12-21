<?php

namespace Tests\Feature;

use App\Services\Archivos;
use Aws\CommandInterface;
use Aws\Exception\AwsException;
use Aws\MockHandler;
use Aws\Result;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ArchivosEnSupabaseTest extends PublicacionesTestCase
{
    private const ENV = [
        'PRIVATE_FILES_DRIVER' => 's3',
        'AWS_ACCESS_KEY_ID' => 'test-key',
        'AWS_SECRET_ACCESS_KEY' => 'test-secret',
        'AWS_DEFAULT_REGION' => 'us-east-1',
        'AWS_BUCKET' => 'privado',
        'AWS_ENDPOINT' => 'https://proyecto.storage.supabase.test/storage/v1/s3',
        'AWS_USE_PATH_STYLE_ENDPOINT' => 'true',
    ];

    private MockHandler $supabase;

    protected function setUp(): void
    {
        parent::setUp();
        $previous = [$_ENV, $_SERVER];
        foreach (self::ENV as $name => $value) {
            $_ENV[$name] = $_SERVER[$name] = $value;
        }
        $disk = (require config_path('filesystems.php'))['disks']['local'];
        [$_ENV, $_SERVER] = $previous;

        $this->supabase = new MockHandler();
        config(['filesystems.disks.local' => [...$disk, 'handler' => $this->supabase, 'retries' => 0]]);
        Storage::forgetDisk('local');
    }

    public function test_an_uploaded_photo_goes_to_the_private_bucket_and_returns_a_signed_link(): void
    {
        $sent = null;
        $this->supabase->append(function (CommandInterface $command) use (&$sent): Result {
            $sent = $command;

            return new Result();
        });

        $url = $this->postJson('/api/v1/me/photo', ['photo' => UploadedFile::fake()->image('yo.jpg')])->assertOk()->json('data.photo_url');

        $path = $this->resident->refresh()->profile_photo_path;
        $this->assertSame(['PutObject', 'privado', $path, 'private'], [$sent->getName(), $sent['Bucket'], $sent['Key'], $sent['ACL']]);
        $this->assertSignedLink($path, $url);
    }

    public function test_receipts_and_invoices_get_a_signed_link_of_five_minutes(): void
    {
        $this->assertSignedLink('facturas/una.pdf', Archivos::enlace('facturas/una.pdf'));
    }

    public function test_a_failed_upload_is_reported_to_the_resident_and_changes_nothing(): void
    {
        $this->supabase->append(fn (CommandInterface $command) => new AwsException('Bucket not found', $command));

        $this->postJson('/api/v1/me/photo', ['photo' => UploadedFile::fake()->image('yo.jpg')])->assertStatus(503)
            ->assertJsonPath('message', 'No pudimos guardar la foto. Inténtalo de nuevo.');

        $this->assertNull($this->resident->refresh()->profile_photo_path);
    }

    private function assertSignedLink(string $path, string $url): void
    {
        $this->assertStringStartsWith("https://proyecto.storage.supabase.test/storage/v1/s3/privado/{$path}?", $url);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $this->assertNotEmpty($query['X-Amz-Signature']);
        $this->assertEqualsWithDelta(300, (int) $query['X-Amz-Expires'], 5);
    }
}
