<?php

namespace Tests\Unit\Ai;

use App\Services\Ai\AiActionRegistry;
use PHPUnit\Framework\TestCase;

class AiActionRegistryTest extends TestCase
{
    private AiActionRegistry $registry;

    protected function setUp(): void
    {
        parent::setUp();
        $this->registry = new AiActionRegistry;
    }

    public function test_allowed_actions_recognized(): void
    {
        $this->assertTrue($this->registry->isAllowed('none'));
        $this->assertTrue($this->registry->isAllowed('show_source'));
        $this->assertTrue($this->registry->isAllowed('open_public_page'));
        $this->assertTrue($this->registry->isAllowed('suggest_search_query'));
        $this->assertTrue($this->registry->isAllowed('ask_clarifying_question'));
    }

    public function test_dangerous_actions_not_allowed(): void
    {
        $this->assertFalse($this->registry->isAllowed('create'));
        $this->assertFalse($this->registry->isAllowed('update'));
        $this->assertFalse($this->registry->isAllowed('delete'));
        $this->assertFalse($this->registry->isAllowed('publish'));
        $this->assertFalse($this->registry->isAllowed('approve'));
        $this->assertFalse($this->registry->isAllowed('reject'));
        $this->assertFalse($this->registry->isAllowed('execute_sql'));
        $this->assertFalse($this->registry->isAllowed('send_email'));
        $this->assertFalse($this->registry->isAllowed('upload_file'));
        $this->assertFalse($this->registry->isAllowed('change_status'));
    }

    public function test_validate_known_action_passes(): void
    {
        $result = $this->registry->validateAction([
            'action' => 'none',
        ]);

        $this->assertTrue($result['valid']);
    }

    public function test_validate_unknown_action_fails(): void
    {
        $result = $this->registry->validateAction([
            'action' => 'delete_all',
        ]);

        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('whitelist', $result['error'] ?? '');
    }

    public function test_none_action_with_params_fails(): void
    {
        $result = $this->registry->validateAction([
            'action' => 'none',
            'params' => ['slug' => 'test'],
        ]);

        $this->assertFalse($result['valid']);
    }

    public function test_open_public_page_with_valid_slug(): void
    {
        $this->assertTrue($this->registry->validatePublicPageSlug('berita'));
        $this->assertTrue($this->registry->validatePublicPageSlug('profil-sekolah'));
        $this->assertTrue($this->registry->validatePublicPageSlug('guru-dan-staf'));
        $this->assertTrue($this->registry->validatePublicPageSlug('berita/kategori/prestasi'));
    }

    public function test_open_public_page_rejects_admin_slug(): void
    {
        $this->assertFalse($this->registry->validatePublicPageSlug('admin/dashboard'));
        $this->assertFalse($this->registry->validatePublicPageSlug('/admin/login'));
    }

    public function test_open_public_page_rejects_external_url(): void
    {
        $this->assertFalse($this->registry->validatePublicPageSlug('https://evil.com'));
        $this->assertFalse($this->registry->validatePublicPageSlug('javascript:alert(1)'));
        $this->assertFalse($this->registry->validatePublicPageSlug('//evil.com'));
    }

    public function test_open_public_page_rejects_path_traversal(): void
    {
        $this->assertFalse($this->registry->validatePublicPageSlug('../../../etc/passwd'));
    }

    public function test_too_many_actions_rejected(): void
    {
        $actions = [];
        for ($i = 0; $i < 6; $i++) {
            $actions[] = ['action' => 'show_source', 'params' => ['source_index' => $i]];
        }

        $result = $this->registry->validateActionList($actions);
        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('Too many', $result['error'] ?? '');
    }

    public function test_duplicate_actions_rejected(): void
    {
        $actions = [
            ['action' => 'show_source', 'params' => ['source_index' => 0]],
            ['action' => 'show_source', 'params' => ['source_index' => 1]],
        ];

        $result = $this->registry->validateActionList($actions);
        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('Duplicate', $result['error'] ?? '');
    }

    public function test_invalid_source_index_rejected(): void
    {
        $result = $this->registry->validateAction([
            'action' => 'show_source',
            'params' => ['source_index' => -1],
        ]);

        $this->assertFalse($result['valid']);
    }

    public function test_valid_action_list_passes(): void
    {
        $actions = [
            ['action' => 'show_source', 'params' => ['source_index' => 0]],
            ['action' => 'suggest_search_query', 'params' => ['query' => 'info ppdb']],
        ];

        $result = $this->registry->validateActionList($actions);
        $this->assertTrue($result['valid']);
    }

    public function test_non_array_action_items_rejected_without_crashing(): void
    {
        $result = $this->registry->validateActionList([
            'Periksa kembali tanggal kegiatan.',
        ]);

        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('must be an object', $result['error'] ?? '');
    }
}
