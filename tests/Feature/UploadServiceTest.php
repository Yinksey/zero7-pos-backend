<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyServiceSignature;
use App\Jobs\ProcessImageJob;
use App\Jobs\ProcessUploadJob;
use App\Models\Upload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            VerifyServiceSignature::class,
        ]);
    }

    public function test_it_uploads_image_and_dispatches_job()
    {
        Storage::fake('s3');
        Queue::fake();

        $file = UploadedFile::fake()->image('test.jpg');

        $response = $this->postJson('/api/upload', [
            'files' => [$file],
            'folder' => 'products',
            'watermark' => true,
            'watermark_text' => 'Sample Watermark',
        ]);

        $response->assertStatus(200);

        // DB record created
        $this->assertDatabaseCount('uploads', 1);

        $upload = Upload::first();

        $this->assertEquals('pending', $upload->status);

        // Temp file exists
        Storage::disk('s3')->assertExists($upload->temp_path);

        // Job dispatched
        Queue::assertPushed(ProcessImageJob::class, function ($job) use ($upload) {
            return $job->uploadId === $upload->id;
        });

        // Response structure
        $response->assertJsonStructure([
            'files' => [
                [
                    'id',
                    'url',
                    'status'
                ]
            ]
        ]);
    }

    public function test_non_image_file_dispatches_upload_job()
    {
        Storage::fake('s3');
        Queue::fake();

        $file = UploadedFile::fake()->create('doc.pdf', 100);

        $this->postJson('/api/upload', [
            'files' => [$file],
            'folder' => 'docs',
        ]);

        Queue::assertPushed(ProcessUploadJob::class);
    }

    public function test_process_image_job_completes_successfully()
    {
        Storage::fake('s3');

        $file = UploadedFile::fake()->image('test.jpg');

        $tempPath = $file->store('temp', 's3');

        $upload = Upload::create([
            'service' => 'test',
            'temp_path' => $tempPath,
            'path' => 'products/test.webp',
            'status' => 'pending',
            'watermark' => false,
            'meta' => [],
        ]);

        $job = new ProcessImageJob($upload->id);
        $job->handle();

        // Final file exists
        Storage::disk('s3')->assertExists($upload->path);

        // Temp deleted
        Storage::disk('s3')->assertMissing($upload->temp_path);

        // DB updated
        $this->assertEquals('done', $upload->fresh()->status);
    }

    public function test_process_upload_job_moves_file()
    {
        Storage::fake('s3');

        $file = UploadedFile::fake()->create('doc.pdf', 100);

        $tempPath = $file->store('temp', 's3');

        $upload = Upload::create([
            'service' => 'test',
            'temp_path' => $tempPath,
            'path' => 'docs/file.pdf',
            'status' => 'pending',
            'watermark' => false,
            'meta' => [],
        ]);

        $job = new ProcessUploadJob($upload->id);
        $job->handle();

        Storage::disk('s3')->assertExists($upload->path);
        Storage::disk('s3')->assertMissing($upload->temp_path);

        $this->assertEquals('done', $upload->fresh()->status);
    }

    public function test_job_marks_upload_as_failed_on_exception()
    {
        Storage::fake('s3');

        $upload = Upload::create([
            'service' => 'test',
            'temp_path' => 'non-existent-file',
            'path' => 'products/fail.webp',
            'status' => 'pending',
            'watermark' => false,
            'meta' => [],
        ]);

        try {
            (new ProcessImageJob($upload->id))->handle();
        } catch (\Throwable $e) {}

        $this->assertEquals('failed', $upload->fresh()->status);
    }
}