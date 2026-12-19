<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use VnrLabs\Beehive\AccessControl\PermissionStatus;
use VnrLabs\Beehive\AccessControlUi\SelectionInput;
use VnrLabs\Beehive\PlatformContracts\PermissionDefinition;

require_once __DIR__.'/UiHostTestCase.php';

final class PermissionSelectorTest extends UiHostTestCase
{
    public function test_selector_marks_only_assignable_or_retained_permissions_as_editable(): void
    {
        $this->inHost(function (): void {
            $permissions = [
                new PermissionStatus('fixture.audit.read', new PermissionDefinition('fixture.audit.read', 'access-control-ui::access.permissions', isAuditRead: true), 'example/fixture', 'active', 'installed'),
                new PermissionStatus('fixture.item.old', null, null, 'obsolete', 'unknown'),
                new PermissionStatus('fixture.item.retired', null, 'example/fixture', 'obsolete', 'installed'),
                new PermissionStatus('fixture.item.future', null, 'example/fixture', 'unsynchronized', 'installed'),
            ];
            $html = Blade::render('<form><x-access-control-ui::permission-selector :permissions="$permissions" :selected="[\'fixture.item.old\']" /></form>', compact('permissions'));
            foreach (['example/fixture', 'Unknown package', 'Audit read', 'Unsynchronized', 'permissions_present', 'Select visible assignable permissions in this package'] as $text) {
                self::assertStringContainsString($text, $html);
            }
            self::assertMatchesRegularExpression('/value="fixture.item.old"\s+checked\s*>/', $html);
            self::assertMatchesRegularExpression('/value="fixture.item.retired"\s+disabled/', $html);
            self::assertMatchesRegularExpression('/value="fixture.item.future"\s+disabled/', $html);
            self::assertStringNotContainsString('<input', Blade::render('<x-access-control-ui::permission-selector :permissions="$permissions" readonly />', compact('permissions')));
        });
    }

    public function test_only_explicit_well_formed_form_payloads_can_replace_grants(): void
    {
        self::assertSame([], SelectionInput::permissions(Request::create('/', 'POST', ['permissions_present' => '1'])));
        self::assertSame(['fixture.item.read'], SelectionInput::permissions(Request::create('/', 'POST', ['permissions_present' => '1', 'permissions' => ['fixture.item.read']])));
        foreach ([[], ['permissions_present' => '1', 'permissions' => 'fixture.item.read'], ['permissions_present' => '1', 'permissions' => [['fixture.item.read']]]] as $invalid) {
            try {
                SelectionInput::permissions(Request::create('/?permissions_present=1', 'POST', $invalid));
                self::fail('Expected invalid selection.');
            } catch (InvalidArgumentException $failure) {
                self::assertSame('access-control-ui::access.invalid_selection', $failure->getMessage());
            }
        }
    }
}
