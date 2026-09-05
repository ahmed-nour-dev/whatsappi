<?php

declare(strict_types=1);

namespace AhmedNour\WhatsAppCloudApi\Tests\Unit;

use AhmedNour\WhatsAppCloudApi\CloudApiClient;
use AhmedNour\WhatsAppCloudApi\TemplateService;
use AhmedNour\WhatsAppCloudApi\Tests\TestCase;

class TemplateServiceErrorClassifierTest extends TestCase
{
    private TemplateService $templates;

    protected function setUp(): void
    {
        parent::setUp();

        $this->templates = new TemplateService(new CloudApiClient);
    }

    public function test_detects_duplicate_language_error_by_subcode(): void
    {
        $result = ['success' => false, 'data' => ['error' => ['error_subcode' => 2388024]], 'error' => null, 'status' => 400];

        $this->assertTrue($this->templates->isDuplicateLanguageError($result));
        $this->assertFalse($this->templates->isLanguageDeletionError($result));
        $this->assertFalse($this->templates->isCategoryMismatchError($result));
    }

    public function test_detects_language_deletion_error_by_message(): void
    {
        $result = ['success' => false, 'data' => [], 'error' => 'Message template language is being deleted', 'status' => 400];

        $this->assertTrue($this->templates->isLanguageDeletionError($result));
    }

    public function test_detects_category_mismatch_error_by_subcode(): void
    {
        $result = ['success' => false, 'data' => ['error' => ['error_subcode' => 2388026]], 'error' => null, 'status' => 400];

        $this->assertTrue($this->templates->isCategoryMismatchError($result));
    }

    public function test_next_template_name_appends_v2_suffix(): void
    {
        $this->assertSame('sample_request_v2', $this->templates->nextTemplateName('sample_request'));
    }

    public function test_next_template_name_increments_existing_suffix(): void
    {
        $this->assertSame('sample_request_v3', $this->templates->nextTemplateName('sample_request_v2'));
    }
}
