<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The knowledge base (docs/) and repo files live outside the web root and must never be served. */
class DocsNotPublicTest extends TestCase
{
    use RefreshDatabase;

    public function test_docs_and_repo_files_are_not_served(): void
    {
        $this->assertFalse(file_exists(public_path('docs')), 'public/docs must not exist');
        $this->assertFalse(is_link(public_path('docs')), 'public/docs must not be a symlink');

        foreach (['/docs', '/docs/', '/docs/KNOWLEDGE-BASE-SPEC.md', '/docs/environments/INDEX.md', '/CLAUDE.md', '/README.md'] as $path) {
            $this->get($path)->assertNotFound();
        }
    }
}
