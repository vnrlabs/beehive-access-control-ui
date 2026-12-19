<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\AccessControlUi;

use Illuminate\Http\Request;
use InvalidArgumentException;

/** @internal */
final class SelectionInput
{
    public static function permissions(Request $request): array
    {
        $values = self::values($request, 'permissions');
        foreach ($values as $value) {
            if (! is_string($value) || trim($value) === '' || mb_strlen($value) > 255 || preg_match('/[[:cntrl:]]/', $value)) {
                throw new InvalidArgumentException('access-control-ui::access.invalid_selection');
            }
        }

        return $values;
    }

    public static function roles(Request $request): array
    {
        $roles = [];
        foreach (self::values($request, 'roles') as $value) {
            if (! is_string($value) || ! preg_match('/\A[1-9][0-9]*\z/', $value) || filter_var($value, FILTER_VALIDATE_INT) === false) {
                throw new InvalidArgumentException('access-control-ui::access.invalid_selection');
            }

            $roles[] = (int) $value;
        }

        return $roles;
    }

    private static function values(Request $request, string $name): array
    {
        $body = $request->request->all();
        $values = array_key_exists($name, $body) ? $body[$name] : [];
        if (($body[$name.'_present'] ?? null) !== '1' || ! is_array($values) || ! array_is_list($values)) {
            throw new InvalidArgumentException('access-control-ui::access.invalid_selection');
        }

        return $values;
    }
}
