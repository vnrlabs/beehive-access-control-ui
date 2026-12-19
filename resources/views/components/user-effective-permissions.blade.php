@props(['account', 'filter' => 'all'])

@inject('effectiveGrantOptions', 'VnrLabs\Beehive\AccessControlUi\EffectiveGrantOptions')
@php
    $view = $effectiveGrantOptions->forAccount($account, $filter);
@endphp

<section class="space-y-3">
    <h2 class="font-semibold">{{ __('access-control-ui::access.effective_permissions') }}</h2>
    <p class="text-sm text-slate-600">{{ __('access-control-ui::access.effective_note') }}</p>
    @forelse ($view['groups'] as $owner => $rows)
        @if ($view['catalogue'])
            <h3 class="font-medium">{{ $owner ?: __('access-control-ui::access.unattributed') }}</h3>
        @endif
        <ul class="divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white">
            @foreach ($rows as ['grant' => $grant, 'status' => $status])
                @php
                    $key = $status?->definition?->translationKey;
                    $label = $key !== null && __($key) !== $key ? __($key) : null;
                @endphp
                <li class="space-y-1 px-4 py-3">
                    <p>@if ($label !== null) <strong>{{ $label }}</strong> · @endif <code>{{ $grant->key }}</code></p>
                    <p class="text-sm text-slate-600">
                        @if ($grant->direct) <span>{{ __('access-control-ui::access.source_direct') }}</span> @endif
                        @if ($grant->roles !== []) <span>{{ __('access-control-ui::access.source_roles', ['roles' => implode(', ', array_column($grant->roles, 'name'))]) }}</span> @endif
                    </p>
                    @if ($status !== null)
                        <p class="text-xs text-slate-600">
                            {{ __('access-control-ui::access.status_'.$status->status) }}
                            @if ($status->definition?->isAuditRead) · {{ __('access-control-ui::access.filter_audit') }} @endif
                        </p>
                    @endif
                </li>
            @endforeach
        </ul>
    @empty
        <p>{{ __('access-control-ui::access.no_effective_permissions') }}</p>
    @endforelse
</section>
