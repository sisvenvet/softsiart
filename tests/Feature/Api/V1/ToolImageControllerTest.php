<?php

namespace Tests\Feature\Api\V1;

use App\Enums\UserRole;
use App\Models\Tool;
use App\Models\ToolImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ToolImageControllerTest extends TestCase
{
    use RefreshDatabase;

    private const string PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_creator_uploads_an_image_that_colleagues_can_open(): void
    {
        $tool = $this->tool();

        $url = $this->actingAs($tool->creator)
            ->postJson("/api/v1/tools/{$tool->id}/images", ['image' => $this->png()])
            ->assertCreated()
            ->assertJsonPath('data.name', 'screen.png')
            ->json('data.url');

        $this->actingAs($this->member())->get($url)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertStreamedContent(base64_decode(self::PNG));
        $this->getJson("/api/v1/tools/{$tool->id}")->assertJsonPath('data.images.0.url', $url);
    }

    public function test_returns_403_when_user_without_a_role_opens_an_image(): void
    {
        $image = ToolImage::factory()->create();

        $this->actingAs(User::factory()->create())
            ->getJson("/api/v1/tools/{$image->tool_id}/images/{$image->id}")
            ->assertForbidden();
    }

    public function test_returns_403_when_member_changes_images_of_someone_else(): void
    {
        $image = ToolImage::factory()->create();
        $path = "/api/v1/tools/{$image->tool_id}/images";

        $this->actingAs($this->member())->postJson($path, ['image' => $this->png()])->assertForbidden();
        $this->actingAs($this->member())->deleteJson("{$path}/{$image->id}")->assertForbidden();

        $this->assertDatabaseCount('tool_images', 1);
    }

    public function test_returns_404_when_the_image_belongs_to_another_tool(): void
    {
        $tool = $this->tool();
        $image = ToolImage::factory()->create();

        $this->actingAs($tool->creator)
            ->deleteJson("/api/v1/tools/{$tool->id}/images/{$image->id}")
            ->assertNotFound();

        $this->assertModelExists($image);
    }

    /**
     * @return array<string, array{UploadedFile}>
     */
    public static function invalidImages(): array
    {
        // A real file, because fake files report a type based on their name.
        $page = tempnam(sys_get_temp_dir(), 'page');
        file_put_contents($page, '<html><script>alert(1)</script></html>');

        return [
            'web page named as an image' => [new UploadedFile($page, 'page.png', 'image/png', test: true)],
            'svg' => [UploadedFile::fake()->createWithContent('image.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')],
            'too large' => [UploadedFile::fake()->create('large.png', 5121, 'image/png')],
        ];
    }

    #[DataProvider('invalidImages')]
    public function test_returns_422_for_an_invalid_image(UploadedFile $file): void
    {
        $tool = $this->tool();

        $this->actingAs($tool->creator)
            ->postJson("/api/v1/tools/{$tool->id}/images", ['image' => $file])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors('image');
        $this->assertDatabaseCount('tool_images', 0);
    }

    public function test_error_names_the_file_that_is_not_an_image(): void
    {
        $tool = $this->tool();
        $damaged = tempnam(sys_get_temp_dir(), 'damaged');
        file_put_contents($damaged, "\u{FFFD}\u{FFFD}t.Exif");

        $this->actingAs($tool->creator)
            ->postJson("/api/v1/tools/{$tool->id}/images", [
                'image' => new UploadedFile($damaged, 'holiday.jpg', 'image/jpeg', test: true),
            ])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors(['image' => "holiday.jpg is damaged or isn't a JPG, PNG, WebP or GIF image."]);
    }

    public function test_returns_422_when_the_tool_has_the_maximum_number_of_images(): void
    {
        $tool = $this->tool();
        ToolImage::factory()->count(ToolImage::MAX_PER_TOOL)->for($tool)->create();

        $this->actingAs($tool->creator)
            ->postJson("/api/v1/tools/{$tool->id}/images", ['image' => $this->png()])
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors(['image' => 'A tool can have at most 6 images.']);
    }

    public function test_deleting_an_image_or_its_tool_deletes_the_files(): void
    {
        $tool = $this->tool();
        $path = "/api/v1/tools/{$tool->id}/images";
        $this->actingAs($tool->creator);
        $first = $this->postJson($path, ['image' => $this->png()])->json('data.id');
        $this->postJson($path, ['image' => $this->png()])->assertCreated();

        $this->deleteJson("{$path}/{$first}")->assertNoContent();
        $this->assertCount(1, Storage::allFiles());

        $this->deleteJson("/api/v1/tools/{$tool->id}")->assertNoContent();
        $this->assertCount(0, Storage::allFiles());
    }

    private function member(): User
    {
        return User::factory()->withRole(UserRole::Backend)->create();
    }

    private function tool(): Tool
    {
        return Tool::factory()->for($this->member(), 'creator')->create();
    }

    private function png(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('screen.png', base64_decode(self::PNG));
    }
}
