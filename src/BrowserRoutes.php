<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\AccessControlUi;

final class BrowserRoutes
{
    /** @return list<string> */
    public static function middleware(): array
    {
        return ['web', 'auth', ...config('access-control-ui.middleware', [])];
    }
}
