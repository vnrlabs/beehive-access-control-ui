@props(['options', 'selected' => [], 'name' => 'roles', 'readonly' => false, 'obsoleteRoleIds' => []])

<fieldset {{ $attributes->class(['space-y-3']) }} data-access-role-selector>
    <legend class="font-semibold">{{ __('access-control-ui::access.roles') }}</legend>
    @unless ($readonly)
        <label class="text-sm" hidden data-role-search-label>
            {{ __('access-control-ui::access.search_roles') }}
            <input type="search" data-role-search class="mt-1 block w-full rounded-md border border-slate-400 px-3 py-2">
        </label>
    @endunless
    <ul class="space-y-2">
        @foreach ($options as $role)
            @if (! $readonly || in_array($role->id, $selected, true))
                <li data-role-option>
                    @if ($readonly)
                        <span>{{ $role->name }}</span>
                    @else
                        <label class="flex items-center gap-2">
                            <input type="checkbox" name="{{ $name }}[]" value="{{ $role->id }}" @checked(in_array($role->id, $selected, true))>
                            <span>{{ $role->name }}</span>
                        </label>
                    @endif
                    @if (in_array($role->id, $obsoleteRoleIds, true))
                        <p class="text-sm text-amber-800">{{ __('access-control-ui::access.retained_obsolete_role') }}</p>
                    @endif
                </li>
            @endif
        @endforeach
    </ul>
    @unless ($readonly)
        <p hidden role="status" data-role-search-empty>{{ __('access-control-ui::access.no_roles_match') }}</p>
    @endunless
</fieldset>

@unless ($readonly)
    @once
        <script>
            document.querySelectorAll('[data-access-role-selector] [data-role-search-label]').forEach(label => label.hidden = false);
            document.addEventListener('DOMContentLoaded', () => {
                document.querySelectorAll('[data-access-role-selector] [data-role-search-label]').forEach(label => label.hidden = false);
            });
            document.addEventListener('input', event => {
                if (!event.target.matches('[data-role-search]')) return;
                const selector = event.target.closest('[data-access-role-selector]');
                const query = event.target.value.trim().toLocaleLowerCase();
                let matches = 0;
                selector.querySelectorAll('[data-role-option]').forEach(option => {
                    option.hidden = !option.textContent.toLocaleLowerCase().includes(query);
                    if (!option.hidden) matches++;
                });
                selector.querySelector('[data-role-search-empty]').hidden = matches !== 0;
            });
        </script>
    @endonce
@endunless
