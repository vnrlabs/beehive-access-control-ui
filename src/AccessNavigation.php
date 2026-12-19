<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\AccessControlUi;

use VnrLabs\Beehive\AccessControl\AccessPermissions;
use VnrLabs\Beehive\UiShell\Navigation\NavigationContributor;
use VnrLabs\Beehive\UiShell\Navigation\NavigationItem;

/** @internal */
final class AccessNavigation implements NavigationContributor
{
    public function items(): iterable
    {
        yield new NavigationItem('access-control-ui.roles', 'vnrlabs/access-control-ui', 'admin', 'platform', 'access-control-ui::access.roles', parent: 'ui-shell.administration', route: 'access-control-ui.roles.index', priority: 20, ability: AccessPermissions::ROLE_READ);
        yield new NavigationItem('access-control-ui.permissions', 'vnrlabs/access-control-ui', 'admin', 'platform', 'access-control-ui::access.permissions', parent: 'ui-shell.administration', route: 'access-control-ui.permissions.index', priority: 21, ability: AccessPermissions::PERMISSION_READ);
    }
}
