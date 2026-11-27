<?php

namespace App\Jobs;

use App\Models\Upload;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class ProcessUploadJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public array $backoff = [10, 30, 60];

    public function __construct(public string $uploadId) {}

    public function handle(): void
    {
        $upload = Upload::findOrFail($this->uploadId);

        try {
            $upload->update(['status' => 'processing']);

            $fileContents = Storage::disk('s3')->get($upload->temp_path);

            Storage::disk('s3')->put(
                $upload->path,
                $fileContents,
                [
                    'visibility' => 'public'
                ]
            );

            Storage::disk('s3')->delete($upload->temp_path);

            $upload->update([
                'status' => 'done',
                'processed_at' => now(),
            ]);

        } catch (\Throwable $e) {

            $upload->update(['status' => 'failed']);

            throw $e;
        }
    }

    public function failed(\Throwable $e): void
    {
        Upload::where('id', $this->uploadId)
            ->update(['status' => 'failed']);
    }
}