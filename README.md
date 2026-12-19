# Beehive Access Control UI

Install `vnrlabs/access-control-ui` in a Laravel 13 host on PHP 8.5. The adapter uses Access Control, Platform Foundation, and UI Shell. Configure native Laravel authentication, the Access Control permission schema and guard, and the host-selected audit recorder for protected mutations.

Publish the adapter configuration with `php artisan vendor:publish --tag=access-control-ui-config`. The default prefix is `admin/access`. Configure additional browser middleware under `middleware`. The native web and auth middleware are always included. Use `role_columns` to set visibility for role name, ID, and guard.

Run `composer validate --strict --no-check-lock` and `composer --working-dir=tests/ci test` from this directory.

Use `<x-access-control-ui::role-selector :options="$roles" :selected="$selectedIds" name="roles" />` inside a host-owned form. Supply authorized `RoleData` options from the protected core service. Use `readonly` to display the selected roles without inputs. Pass `obsoleteRoleIds` only when independent authorization permits the caller to inspect that metadata. Filtering hides options visually and leaves selected native inputs in the form.

Bind the `accessAccount` route parameter through native Laravel `Route::bind()` to a freshly resolved compatible account, applying host scope in the binding. The core independently authorizes the bound account. Embedded forms may select a configured `return_destinations` entry containing a local named route, Gate ability, and target parameter name. Signed form action URLs bind the destination to the submitted target. Missing, invalid, or unauthorized destinations fall back to the standalone account access page.

## Routes and embedding

The route-name prefix is `access-control-ui.`. Role routes use `roles.index`, `roles.create`, `roles.store`, `roles.show`, `roles.edit`, `roles.rename`, `roles.confirm-delete`, `roles.delete`, `roles.permissions`, and `roles.permissions.replace`. The catalogue uses `permissions.index`, `permissions.confirm-remove`, and `permissions.remove`. The supplied-account screen is `users.show`, with separate `users.roles.replace` and `users.permissions.replace` submissions. Role and permission navigation attaches when UI Shell's admin area is enabled.

- `role-selector` accepts authorized `options`, integer `selected` IDs, an input `name`, optional `readonly`, and independently authorized `obsoleteRoleIds`.
- `permission-selector` accepts an authorized list of `PermissionStatus` named `permissions`, `selected` keys, `name`, and `readonly`. Editable output includes a `<name>_present` sentinel. Validate the list and delegate it to the protected service. Obsolete selections may be retained or removed.
- `user-roles` and `user-direct-permissions` take an authorized supplied `account` and an optional configured `returnDestination` key. Place them beside any host form. Each owns its own CSRF-protected form.
- `user-effective-permissions` takes `account` and an optional `filter` of `all`, `role`, `direct`, or `obsolete`. Catalogue permission controls grouping, labels and status.

Use Laravel's namespaced view and translation overrides and the UI Shell theme configuration. Include `@source '../../vendor/vnrlabs/access-control-ui/resources/views';` in the host Tailwind source list. Selectors work with native form controls. Their optional inline scripts enhance search and bulk selection on hosts that permit them. For embedding and native form submission examples, see the [independent browser fixture](tests/IndependentUiTest.php).

## Standalone CI

Run `composer --working-dir=tests/ci test` with PHP 8.5, Git and Composer. The test fixture fetches the pinned standalone dependencies into a temporary directory. Development aliases exist only in the clean consumer fixture. See [migration provenance](MIGRATION_PROVENANCE.md) for the original source revision.
