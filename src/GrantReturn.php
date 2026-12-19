<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\AccessControlUi;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;

final readonly class GrantReturn
{
    public function __construct(private Gate $gate) {}

    public function action(string $route, Authenticatable $account, ?string $destination = null): string
    {
        $parameters = ['accessAccount' => $account->getAuthIdentifier()];
        if ($destination === null) {
            return route($route, $parameters, absolute: false);
        }

        return URL::temporarySignedRoute($route, now()->addMinutes(30), $parameters + ['return' => $destination], absolute: false);
    }

    public function redirect(Request $request, Authenticatable $account): RedirectResponse
    {
        $key = $request->query('return');
        if (is_string($key) && $request->hasValidRelativeSignature()) {
            $destination = config('access-control-ui.return_destinations')[$key] ?? null;
            if (is_array($destination) && isset($destination['route'], $destination['ability'], $destination['parameter'])
                && Route::has($destination['route']) && $this->gate->allows($destination['ability'], $account)) {
                try {
                    return redirect()->to(route($destination['route'], [$destination['parameter'] => $account->getAuthIdentifier()], absolute: false));
                } catch (UrlGenerationException) {
                    // Fall back if the host route needs context it cannot reconstruct here.
                }
            }
        }

        return redirect()->route('access-control-ui.users.show', ['accessAccount' => $account->getAuthIdentifier()]);
    }
}
