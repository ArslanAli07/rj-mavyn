<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Services\SitemapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitemapSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_generated_files_are_publicly_readable_even_with_a_private_shell_umask(): void
    {
        $directory = sys_get_temp_dir().'/mavyn-sitemap-'.bin2hex(random_bytes(6));
        mkdir($directory, 0700);
        $service = new class($directory) extends SitemapService
        {
            public function __construct(private string $directory) {}

            public function sitemapPath(): string
            {
                return $this->directory.'/sitemap.xml';
            }

            public function robotsPath(): string
            {
                return $this->directory.'/robots.txt';
            }
        };
        $previousMask = umask(0077);

        try {
            // Cover both newly created files and repair of existing private files.
            foreach ([false, true] as $existing) {
                if ($existing) {
                    chmod($service->sitemapPath(), 0600);
                    chmod($service->robotsPath(), 0600);
                }
                $service->generate();
                foreach ([$service->sitemapPath(), $service->robotsPath()] as $path) {
                    clearstatcache(true, $path);
                    $this->assertSame(0644, fileperms($path) & 0777);
                }
            }
        } finally {
            umask($previousMask);
            foreach ([$service->sitemapPath(), $service->robotsPath()] as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
            rmdir($directory);
        }
    }

    public function test_sitemap_includes_parent_categories_with_all_param_and_blog_posts(): void
    {
        $parent = Category::create(['name' => 'Men', 'slug' => 'for-men', 'parent_id' => null, 'is_active' => true]);
        $child = Category::create(['name' => 'Men Jackets', 'slug' => 'for-men-jackets', 'parent_id' => $parent->id, 'is_active' => true]);

        $post = Post::create([
            'title' => 'Leather Care Guide',
            'slug' => 'leather-care-guide',
            'content' => 'Content...',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $service = app(SitemapService::class);
        $sitemap = $service->buildSitemap();
        $urls = collect($sitemap->getTags())->map(fn ($t) => $t->url)->all();

        $this->assertContains(route('category.show', $parent->slug) . '?all=1', $urls);
        $this->assertContains(route('category.show', $child->slug), $urls);
        $this->assertContains(route('blog.index'), $urls);
        $this->assertContains(route('blog.show', $post->slug), $urls);
    }
}
