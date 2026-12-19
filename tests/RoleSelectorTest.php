<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use VnrLabs\Beehive\AccessControl\RoleData;

require_once __DIR__.'/UiHostTestCase.php';

final class RoleSelectorTest extends UiHostTestCase
{
    public function test_selector_renders_only_supplied_roles_and_preserves_native_input_semantics(): void
    {
        $this->inHost(function (): void {
            $options = [new RoleData(3, 'Support', 'web'), new RoleData(6, '<Review>', 'web')];
            $create = Blade::render('<form><x-access-control-ui::role-selector :options="$options" name="memberships" /></form>', compact('options'));
            self::assertStringContainsString('name="memberships[]" value="3"', $create);
            self::assertStringNotContainsString(' checked', $create);
            self::assertStringContainsString('&lt;Review&gt;', $create);
            self::assertStringContainsString('Search roles', $create);
            self::assertStringNotContainsString('retained obsolete permissions', $create);
            self::assertSame(1, substr_count($create, '<form'));
            $edit = Blade::render('<x-access-control-ui::role-selector :options="$options" :selected="[6]" :obsolete-role-ids="[6]" />', compact('options'));
            self::assertMatchesRegularExpression('/value="6"\s+checked/', $edit);
            self::assertStringContainsString('retained obsolete permissions', $edit);
            self::assertStringNotContainsString('disabled', $edit);
            $read = Blade::render('<x-access-control-ui::role-selector :options="$options" :selected="[6]" readonly />', compact('options'));
            self::assertStringContainsString('&lt;Review&gt;', $read);
            self::assertStringNotContainsString('Support', $read);
            self::assertStringNotContainsString('<input', $read);
        });
    }
}
