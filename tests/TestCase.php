<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    protected ?string $auditAnchorPath = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->auditAnchorPath = storage_path('framework/testing/audit-anchors/'.Str::random(10));
        config(['audit.anchor_path' => $this->auditAnchorPath]);
    }

    protected function tearDown(): void
    {
        if ($this->auditAnchorPath !== null) {
            File::deleteDirectory($this->auditAnchorPath);
        }

        parent::tearDown();
    }
}
