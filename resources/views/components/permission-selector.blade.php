@props(['permissions', 'selected' => [], 'name' => 'permissions', 'readonly' => false])

@php
    $groups = collect($permissions)->groupBy(fn ($permission) => $permission->packageName ?? '');
@endphp
<fieldset {{ $attributes->class(['space-y-4']) }} data-access-permission-selector>
    <legend class="font-semibold">{{ __('access-control-ui::access.permissions') }}</legend>
    @unless ($readonly)
        <input type="hidden" name="{{ $name }}_present" value="1">
        <div hidden data-permission-enhancement>
            <label>{{ __('access-control-ui::access.search_permissions') }}
                <input type="search" data-permission-search class="rounded-md border border-slate-400 px-3 py-2">
            </label>
            <label>{{ __('access-control-ui::access.permission_filter') }}
                <select data-permission-filter class="rounded-md border border-slate-400 px-3 py-2">
                    @foreach (['all', 'assigned', 'unassigned', 'audit'] as $kind)
                        <option value="{{ $kind }}">{{ __('access-control-ui::access.filter_'.$kind) }}</option>
                    @endforeach
                </select>
            </label>
            <span>{{ __('access-control-ui::access.selected_permissions') }} <output data-permission-count aria-live="polite">{{ count($selected) }}</output></span>
        </div>
    @endunless
    @foreach ($groups as $owner => $group)
        <details class="rounded-lg border border-slate-200 p-3" data-permission-group open>
            <summary class="cursor-pointer font-medium">{{ $owner ?: __('access-control-ui::access.unattributed') }}</summary>
            @unless ($readonly)
                <div hidden data-permission-enhancement>
                    <button type="button" class="text-sm underline" data-permission-select>{{ __('access-control-ui::access.select_visible_permissions') }}</button>
                    <button type="button" class="ml-2 text-sm underline" data-permission-clear>{{ __('access-control-ui::access.clear_visible_permissions') }}</button>
                </div>
            @endunless
            <ul class="mt-2 space-y-2">
                @foreach ($group as $permission)
                    @php
                        $chosen = in_array($permission->key, $selected, true);
                        $translation = $permission->definition?->translationKey;
                        $label = $translation !== null && __($translation) !== $translation ? __($translation) : $permission->key;
                    @endphp
                    <li data-permission-option data-audit="{{ $permission->definition?->isAuditRead ? 'yes' : 'no' }}" data-assignable="{{ $permission->assignable() ? 'yes' : 'no' }}">
                        <label class="block">
                            @unless ($readonly)
                                <input type="checkbox" name="{{ $name }}[]" value="{{ $permission->key }}" @checked($chosen) @disabled(!$chosen && !$permission->assignable())>
                            @endunless
                            {{ $label }}
                            @if ($readonly && $chosen) <span class="text-sm">{{ __('access-control-ui::access.filter_assigned') }}</span> @endif
                        </label>
                        <div class="text-sm text-slate-600">
                            {{ $permission->key }} · {{ __('access-control-ui::access.status_'.$permission->status) }}
                            @if ($permission->definition?->isAuditRead) · {{ __('access-control-ui::access.filter_audit') }} @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </details>
    @endforeach
</fieldset>

@unless ($readonly)
    @once
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                document.querySelectorAll('[data-access-permission-selector] [data-permission-enhancement]').forEach(element => element.hidden = false);
            });
            function refreshAccessPermissionSelector(selector) {
                const query = selector.querySelector('[data-permission-search]').value.trim().toLocaleLowerCase();
                const filter = selector.querySelector('[data-permission-filter]').value;
                let selected = 0;
                selector.querySelectorAll('[data-permission-option]').forEach(option => {
                    const input = option.querySelector('input');
                    if (input.checked) selected++;
                    option.hidden = !option.textContent.toLocaleLowerCase().includes(query)
                        || (filter === 'assigned' && !input.checked)
                        || (filter === 'unassigned' && input.checked)
                        || (filter === 'audit' && option.dataset.audit !== 'yes');
                });
                selector.querySelector('[data-permission-count]').value = selected;
            }
            document.addEventListener('input', event => {
                const selector = event.target.closest('[data-access-permission-selector]');
                if (selector) refreshAccessPermissionSelector(selector);
            });
            document.addEventListener('click', event => {
                const button = event.target.closest('[data-permission-select], [data-permission-clear]');
                if (!button) return;
                const select = button.hasAttribute('data-permission-select');
                button.closest('[data-permission-group]').querySelectorAll('[data-permission-option]:not([hidden])').forEach(option => {
                    const input = option.querySelector('input');
                    if (!input.disabled && (!select || option.dataset.assignable === 'yes')) input.checked = select;
                });
                refreshAccessPermissionSelector(button.closest('[data-access-permission-selector]'));
            });
        </script>
    @endonce
@endunless
