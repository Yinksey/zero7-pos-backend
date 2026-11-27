<?php

namespace App\Jobs;

namespace App\Jobs;

use App\Models\Upload;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class ProcessImageJob implements ShouldQueue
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

            // 1. Load temp file
            $fileContents = Storage::disk('s3')->get($upload->temp_path);

            $manager = new ImageManager(new Driver());
            $img = $manager->read($fileContents);

            // 2. Optimize
            $img->scaleDown(width: 1600);

            // 3. Watermark
            if ($upload->watermark) {

                $watermarkCanvas = $this->buildWatermark($manager, $img, $upload);

                $img->place($watermarkCanvas, 'center', 0, 0, 38);
            }

            // 4. Encode
            $encoded = $img->toWebp(80);

            // 5. Save final
            Storage::disk('s3')->put(
                $upload->path,
                (string) $encoded,
                [
                    'visibility' => 'public'
                ]
            );

            // 6. Cleanup temp
            Storage::disk('s3')->delete($upload->temp_path);

            // 7. Update DB success
            $upload->update([
                'status' => 'done',
                'processed_at' => now(),
            ]);

        } catch (\Throwable $e) {

            $upload->update([
                'status' => 'failed',
            ]);

            throw $e;
        }
    }

    private function buildWatermark($manager, $img, $upload)
    {
        $width = $img->width();
        $height = $img->height();

        $boldFont = public_path('fonts/Roboto-Bold.ttf');
        $mediumFont = public_path('fonts/Roboto-Medium.ttf');

        $line1 = strtoupper('Posted on EasyBud');

        $line2 = isset($upload->meta['watermark_text'])
            ? strtoupper($upload->meta['watermark_text'])
            : strtoupper('USER');

        $fontSize = intval($width * 0.04);
        $spacing = $fontSize / 1.1;

        $canvas = $manager->create($width, $height)->fill('rgba(0,0,0,0)');

        $canvas->text($line1, $width / 2, ($height / 2) - ($spacing / 2), function ($font) use ($mediumFont, $fontSize) {
            $font->file($mediumFont);
            $font->size($fontSize * 0.5);
            $font->color('#000');
            $font->stroke('#fff', 1);
            $font->align('center');
            $font->valign('middle');
        });

        $canvas->text($line2, $width / 2, ($height / 2) + ($spacing / 2), function ($font) use ($boldFont, $fontSize) {
            $font->file($boldFont);
            $font->size($fontSize);
            $font->color('#000');
            $font->stroke('#fff', 1.5);
            $font->align('center');
            $font->valign('middle');
        });

        return $canvas;
    }

    public function failed(\Throwable $e): void
    {
        Upload::where('id', $this->uploadId)
            ->update(['status' => 'failed']);
    }
}