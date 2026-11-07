<?php

use App\Models\AuditEvent;
use App\Models\MediaAsset;
use App\Models\User;
use App\Services\MediaLibrary;
use App\Services\MediaProcessor;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Storage::fake('media');
});

function uploadLibraryImage(string $name = 'wedding.jpg'): MediaAsset
{
    $file = UploadedFile::fake()->image($name, 120, 80);

    return app(MediaLibrary::class)->upload([$file])[0];
}

it('protects every media route from guests and ordinary users', function () {
    $image = uploadLibraryImage();
    foreach (['/admin/media', '/admin/media/'.$image->id, '/admin/media/'.$image->id.'/image/thumb', '/admin/media/selection?ids[]='.$image->id] as $url) {
        $this->get($url)->assertRedirect('/login');
    }
    $this->actingAs(User::factory()->create());
    foreach (['/admin/media', '/admin/media/'.$image->id, '/admin/media/'.$image->id.'/image/thumb', '/admin/media/selection?ids[]='.$image->id] as $url) {
        $this->get($url)->assertForbidden();
    }
    $this->post('/admin/media', [])->assertForbidden();
    $this->patch('/admin/media/'.$image->id, [])->assertForbidden();
    $this->delete('/admin/media', ['ids' => [$image->id]])->assertForbidden();
});

it('lets editors upload describe and select while keeping deletion and business management restricted', function () {
    $this->actingAs(businessStaff('editor'));
    $this->postJson('/admin/media', ['images' => [UploadedFile::fake()->image('garden.jpg', 120, 80)]])->assertCreated()->assertJsonPath('data.0.title', 'garden');
    $image = MediaAsset::sole();
    $this->patch('/admin/media/'.$image->id, ['title' => 'Garden ceremony', 'alt_text' => 'Flowers framing a garden ceremony', 'caption' => '<script>private</script>', 'client_approved' => '1', 'storage_key' => '../outside'])->assertSessionHasNoErrors();
    expect($image->fresh()->alt_text)->toBe('Flowers framing a garden ceremony')->and($image->fresh()->storage_key)->not->toBe('../outside');
    $this->get('/admin/media/'.$image->id)->assertOk()->assertSee('&lt;script&gt;private&lt;/script&gt;', false)->assertDontSee('<script>private</script>', false);
    $this->getJson('/admin/media/selection?ids[]='.$image->id)->assertOk()->assertJsonPath('data.0.id', $image->id);
    $this->delete('/admin/media', ['ids' => [$image->id]])->assertForbidden();
    $this->get('/admin/enquiries')->assertForbidden();
    $this->get('/admin/calendar')->assertForbidden();
});

it('preserves exact private masters and generates bounded WebP derivatives', function () {
    $this->actingAs(businessStaff());
    $file = UploadedFile::fake()->image('beautiful photograph.jpg', 2800, 160);
    $hash = hash_file('sha256', $file->getRealPath());
    $this->postJson('/admin/media', ['images' => [$file]])->assertCreated();
    $image = MediaAsset::sole();
    expect(hash('sha256', Storage::disk('media')->get($image->storage_key.'/master')))->toBe($hash);
    expect($image->width)->toBe(2800)->and($image->height)->toBe(160);
    foreach (MediaProcessor::WIDTHS as $name => $width) {
        $bytes = Storage::disk('media')->get($image->variants[$name]['path']);
        $info = getimagesizefromstring($bytes);
        expect($info['mime'])->toBe('image/webp')->and($info[0])->toBe($width);
    }
    $response = $this->get('/admin/media/'.$image->id.'/image/large')->assertOk()->assertHeader('Content-Type', 'image/webp')->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
    $this->get('/admin/media/'.$image->id.'/image/master')->assertNotFound();
    $json = $this->getJson('/admin/media')->assertOk()->getContent();
    expect($json)->not->toContain($image->storage_key)->not->toContain('storage/app/')->not->toContain('master');
    expect(AuditEvent::where('action', 'media.uploaded')->count())->toBe(1);
});

it('does not upscale small images and retains PNG transparency', function () {
    $source = imagecreatetruecolor(40, 20);
    imagealphablending($source, false);
    imagesavealpha($source, true);
    imagefill($source, 0, 0, imagecolorallocatealpha($source, 0, 0, 0, 127));
    ob_start();
    imagepng($source);
    $png = ob_get_clean();
    imagedestroy($source);
    $image = app(MediaLibrary::class)->upload([UploadedFile::fake()->createWithContent('transparent.png', $png)])[0];
    foreach ($image->variants as $variant) {
        expect($variant['width'])->toBe(40)->and($variant['height'])->toBe(20);
    }
    $preview = imagecreatefromstring(Storage::disk('media')->get($image->variants['thumb']['path']));
    expect((imagecolorat($preview, 0, 0) >> 24) & 127)->toBe(127);
    imagedestroy($preview);
});

it('corrects JPEG EXIF orientation and strips source metadata from previews', function () {
    $source = imagecreatetruecolor(120, 80);
    imagefilledrectangle($source, 0, 0, 59, 79, imagecolorallocate($source, 240, 0, 0));
    imagefilledrectangle($source, 60, 0, 119, 79, imagecolorallocate($source, 0, 0, 240));
    ob_start();
    imagejpeg($source, null, 95);
    $jpeg = ob_get_clean();
    imagedestroy($source);
    $exif = "Exif\0\0II".pack('v', 42).pack('V', 8).pack('v', 1).pack('v', 0x112).pack('v', 3).pack('V', 1).pack('v', 6)."\0\0".pack('V', 0);
    $jpeg = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);
    $file = UploadedFile::fake()->createWithContent('rotated.jpg', $jpeg);
    $image = app(MediaLibrary::class)->upload([$file])[0];
    expect($image->width)->toBe(80)->and($image->height)->toBe(120);
    expect(Storage::disk('media')->get($image->storage_key.'/master'))->toBe($jpeg);
    $bytes = Storage::disk('media')->get($image->variants['full']['path']);
    expect($bytes)->not->toContain('Exif');
    $preview = imagecreatefromstring($bytes);
    $top = imagecolorsforindex($preview, imagecolorat($preview, 40, 20));
    expect($top['red'])->toBeGreaterThan(200);
    imagedestroy($preview);
});

it('rejects non-images, SVG and oversized file uploads', function (string $name, string $mime, int $size) {
    $this->actingAs(businessStaff())->postJson('/admin/media', ['images' => [UploadedFile::fake()->create($name, $size, $mime)]])->assertUnprocessable()->assertJsonValidationErrors('images.0');
    expect(MediaAsset::count())->toBe(0)->and(Storage::disk('media')->allFiles())->toBeEmpty();
})->with([['script.php', 'image/jpeg', 1], ['vector.svg', 'image/svg+xml', 1], ['too-large.jpg', 'image/jpeg', 20481]]);

it('rejects excessive pixel dimensions before decoding or storing the master', function () {
    $file = UploadedFile::fake()->image('bomb.png', 1, 1);
    $bytes = file_get_contents($file->getRealPath());
    $bytes = substr_replace($bytes, pack('N', 12001), 16, 4);
    $bytes = substr_replace($bytes, pack('N', crc32(substr($bytes, 12, 17))), 29, 4);
    $file = UploadedFile::fake()->createWithContent('bomb.png', $bytes);
    expect(fn () => app(MediaLibrary::class)->upload([$file]))->toThrow(ValidationException::class);
    expect(MediaAsset::count())->toBe(0)->and(Storage::disk('media')->allFiles())->toBeEmpty();
});

it('registers batches atomically and removes partial files after processing fails', function () {
    $real = new MediaProcessor;
    $calls = 0;
    $processor = Mockery::mock(MediaProcessor::class);
    $processor->shouldReceive('process')->twice()->andReturnUsing(function ($file, $key) use ($real, &$calls) {
        if (++$calls === 2) {
            throw ValidationException::withMessages(['images' => 'Synthetic processing failure']);
        }

        return $real->process($file, $key);
    });
    app()->instance(MediaProcessor::class, $processor);
    expect(fn () => app(MediaLibrary::class)->upload([UploadedFile::fake()->image('first.jpg'), UploadedFile::fake()->image('second.jpg')]))->toThrow(ValidationException::class);
    expect(MediaAsset::count())->toBe(0)->and(AuditEvent::where('action', 'media.uploaded')->count())->toBe(0)->and(Storage::disk('media')->allFiles())->toBeEmpty();
});

it('filters and paginates searchable metadata with safe picker output', function () {
    $image = uploadLibraryImage('ceremony.jpg');
    $this->actingAs(businessStaff('editor'))->getJson('/admin/media?search=ceremony&filter=needs-alt&type=image%2Fjpeg')->assertOk()->assertJsonPath('pagination.total', 1);
    $this->getJson('/admin/media?filter=approved')->assertOk()->assertJsonPath('pagination.total', 0);
    $this->get('/admin/media?view=list')->assertOk()->assertSee('media-list');
    $this->getJson('/admin/media?view=invalid')->assertUnprocessable();
    $this->getJson('/admin/media/selection?ids[]=999999')->assertUnprocessable();
    expect($image->toArray())->not->toHaveKeys(['storage_key', 'variants', 'sha256']);
});

it('supports reused images and blocks the entire delete batch while any reference exists', function () {
    $used = uploadLibraryImage('used.jpg');
    $unused = uploadLibraryImage('unused.jpg');
    $library = app(MediaLibrary::class);
    $library->reference($used->id, 'portfolio', 10, 'cover');
    $library->reference($used->id, 'story', 20, 'gallery');
    $library->reference($used->id, 'story', 20, 'gallery');
    expect($used->references()->count())->toBe(2);
    $this->actingAs(businessStaff())->delete('/admin/media', ['ids' => [$unused->id, $used->id]])->assertSessionHasErrors('media');
    expect(MediaAsset::count())->toBe(2)->and(Storage::disk('media')->exists($unused->storage_key.'/master'))->toBeTrue();
    $library->unreference($used->id, 'portfolio', 10, 'cover');
    $library->unreference($used->id, 'story', 20, 'gallery');
    $this->delete('/admin/media', ['ids' => [$used->id, $unused->id]])->assertSessionHasNoErrors();
    expect(MediaAsset::count())->toBe(0)->and(MediaAsset::onlyTrashed()->count())->toBe(2)->and(Storage::disk('media')->allFiles())->toBeEmpty();
    $this->get('/admin/media/'.$used->id.'/image/thumb')->assertNotFound();
    $this->getJson('/admin/media/selection?ids[]='.$used->id)->assertUnprocessable();
    expect(fn () => $library->reference($used->id, 'story', 30, 'cover'))->toThrow(ModelNotFoundException::class);
});

it('retains a private deletion tombstone if file cleanup fails and supports retry', function () {
    $image = uploadLibraryImage();
    $disk = Storage::disk('media');
    $failure = Mockery::mock($disk)->makePartial();
    $attempts = 0;
    $failure->shouldReceive('deleteDirectory')->with($image->storage_key)->twice()->andReturnUsing(function ($key) use ($disk, &$attempts) {
        if (++$attempts === 1) {
            throw new RuntimeException('Synthetic storage failure');
        }

        return $disk->deleteDirectory($key);
    });
    Storage::shouldReceive('disk')->with('media')->andReturn($failure);
    expect(app(MediaLibrary::class)->delete([$image->id]))->toBeFalse();
    expect(MediaAsset::count())->toBe(0)->and(MediaAsset::onlyTrashed()->count())->toBe(1);
    expect(app(MediaLibrary::class)->purge($image->fresh()))->toBeTrue();
    expect($disk->allFiles())->toBeEmpty();
});

it('rejects empty or excessive batches and damaged image content', function () {
    $this->actingAs(businessStaff('editor'))->postJson('/admin/media', ['images' => []])->assertUnprocessable();
    $files = array_map(fn ($i) => UploadedFile::fake()->image('test-'.$i.'.jpg'), range(1, 9));
    $this->postJson('/admin/media', ['images' => $files])->assertUnprocessable()->assertJsonValidationErrors('images');
    $this->postJson('/admin/media', ['images' => [UploadedFile::fake()->createWithContent('fake.jpg', '<?php echo "bad";')]])->assertUnprocessable();
    expect(MediaAsset::count())->toBe(0)->and(Storage::disk('media')->allFiles())->toBeEmpty();
});

it('returns picker ids in selected order with pagination and no originals exposed after logout', function () {
    $image = uploadLibraryImage();
    $second = uploadLibraryImage('second.jpg');
    for ($i = 0; $i < 24; $i++) {
        uploadLibraryImage('pagination-'.$i.'.jpg');
    }
    $this->actingAs(businessStaff('editor'))->getJson('/admin/media?page=2')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('pagination.total', 26);
    $this->getJson('/admin/media/selection?ids[]='.$second->id.'&ids[]='.$image->id)->assertOk()->assertJsonPath('data.0.id', $second->id)->assertJsonPath('data.1.id', $image->id);
    $this->get('/admin/media/'.$image->id.'/image/unknown')->assertNotFound();
    $this->post('/logout');
    $this->get('/admin/media/'.$image->id.'/image/full')->assertRedirect('/login');
    $this->get('/storage/'.$image->storage_key.'/master')->assertForbidden();
    $this->get('/media/'.$image->id)->assertNotFound();
});

it('bounds portrait derivatives on both axes and de-duplicates small-image srcsets', function () {
    $image = app(MediaLibrary::class)->upload([UploadedFile::fake()->image('portrait.jpg', 400, 800)])[0];
    expect($image->variants['thumb']['width'])->toBe(160)->and($image->variants['thumb']['height'])->toBe(320);
    foreach ($image->variants as $name => $variant) {
        expect($variant['width'])->toBeLessThanOrEqual(MediaProcessor::WIDTHS[$name])->and($variant['height'])->toBeLessThanOrEqual(MediaProcessor::WIDTHS[$name]);
    }
    $small = uploadLibraryImage();
    expect(explode(', ', $small->variantSrcset()))->toHaveCount(1);
});

it('retains upload feedback across authenticated thumbnails and picker reads until an HTML page consumes it', function () {
    Storage::fake('media');
    $this->actingAs(businessStaff('editor'));
    $upload = $this->postJson('/admin/media', ['images' => [UploadedFile::fake()->image('feedback.jpg', 120, 80)]])->assertCreated()->assertSessionHas('status');
    $id = $upload->json('data.0.id');
    $this->get('/admin/media/'.$id.'/image/thumb')->assertOk()->assertSessionHas('status');
    $this->getJson('/admin/media')->assertOk()->assertSessionHas('status');
    $this->get('/admin/media')->assertOk()->assertSee('1 photographs uploaded privately. Add alternative text before using them.');
    $this->get('/admin/media')->assertOk()->assertDontSee('1 photographs uploaded privately. Add alternative text before using them.');
});
