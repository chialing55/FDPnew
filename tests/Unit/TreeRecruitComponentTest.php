<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class TreeRecruitComponentTest extends TestCase
{
    public function test_defaults_are_research_independent_and_keep_fushan_button_style(): void
    {
        $html = Blade::render('<x-tree-entry.recruit grid-id="new-grid" main-grid-id="main-grid" />');
        $this->assertStringContainsString('class="recruit recruitbutton"', $html);
        $this->assertStringContainsString('data-tree-recruit-open-method="openRecruit"', $html);
        $this->assertStringContainsString('new-grid-save-top', $html);
        $this->assertStringContainsString('new-grid-save-bottom', $html);
        $this->assertStringNotContainsString('migration', $html);
        $this->assertStringNotContainsString('哈盆', $html);
    }

    public function test_research_can_customize_labels_endpoint_notes_and_unavailable_message(): void
    {
        $html = Blade::render('<x-tree-entry.recruit grid-id="custom" main-grid-id="main" button-label="新增樹" title="本次新增" save-label="儲存本批" open-method="openNewTrees">研究說明</x-tree-entry.recruit>');
        foreach (['新增樹', '本次新增', '儲存本批', '研究說明', 'data-tree-recruit-open-method="openNewTrees"'] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
        $unavailable = Blade::render('<x-tree-entry.recruit grid-id="custom" main-grid-id="main" :ready="false" unavailable-message="請先完成名單" />');
        $this->assertStringContainsString('請先完成名單', $unavailable);
        $this->assertStringNotContainsString('data-tree-recruit-toggle', $unavailable);
        $this->assertStringNotContainsString('migration', $unavailable);
    }
}
