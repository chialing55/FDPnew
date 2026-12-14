<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class InputPreparationComponentTest extends TestCase
{
    private function renderPanel(array $options = []): string
    {
        return Blade::render('<x-data-entry.input-preparation :ready="$ready" :entry="$entry" :first-entry-url="$firstEntryUrl"
            :action="$action" :prepare-method="$prepareMethod" :tables-exist="$tablesExist"
            :message="$message" :message-status="$messageStatus"><div id="existing-input">既有輸入介面</div></x-data-entry.input-preparation>',
            array_replace(['ready' => false, 'entry' => '1', 'firstEntryUrl' => '/entry1', 'action' => '/prepare',
                'prepareMethod' => null, 'tablesExist' => true, 'message' => '', 'messageStatus' => 'info'], $options));
    }

    public function test_admin_post_form_has_csrf_and_regular_users_only_see_instructions(): void
    {
        $this->actingAs(new User(['is_admin' => 1]));
        $html = $this->renderPanel();
        $this->assertStringContainsString('method="POST"', $html);
        $this->assertStringContainsString('name="_token"', $html);
        $this->assertStringContainsString('disabled = true', $html);
        $this->assertStringNotContainsString('existing-input', $html);
        $this->actingAs(new User(['is_admin' => 0]));
        $html = $this->renderPanel();
        $this->assertStringContainsString('請通知管理員建立', $html);
        $this->assertStringNotContainsString('<form', $html);
        $this->assertStringNotContainsString('wire:click', $html);
    }

    public function test_second_entry_never_shows_creation_button_for_either_role(): void
    {
        foreach ([0, 1] as $isAdmin) {
            $this->actingAs(new User(['is_admin' => $isAdmin]));
            $html = $this->renderPanel(['entry' => '2']);
            $this->assertStringContainsString('請由管理員至', $html);
            $this->assertStringContainsString('href="/entry1"', $html);
            $this->assertStringNotContainsString('<button', $html);
        }
    }

    public function test_livewire_transport_has_loading_state_and_standard_feedback(): void
    {
        $this->actingAs(new User(['is_admin' => 1]));
        $html = $this->renderPanel(['action' => null, 'prepareMethod' => 'prepare', 'message' => '建立失敗', 'messageStatus' => 'error']);
        $this->assertStringContainsString('wire:click="prepare"', $html);
        $this->assertStringContainsString('wire:loading.attr="disabled"', $html);
        $this->assertStringContainsString('建立中…', $html);
        $this->assertStringContainsString('app-feedback-note--error', $html);
        $this->assertStringContainsString('建立失敗', $html);
        $this->assertStringNotContainsString('<form', $html);
    }

    public function test_missing_tables_only_show_setup_message_and_ready_only_shows_input_slot(): void
    {
        $this->actingAs(new User(['is_admin' => 1]));
        $html = $this->renderPanel(['tablesExist' => false]);
        $this->assertStringContainsString('migration', $html);
        $this->assertStringNotContainsString('<button', $html);
        $html = $this->renderPanel(['ready' => true]);
        $this->assertStringContainsString('existing-input', $html);
        $this->assertStringNotContainsString('建立本次輸入表單', $html);
    }
}
