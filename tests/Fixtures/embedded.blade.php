<form method="post" action="/fixture/accounts/{{ $account->getAuthIdentifier() }}">
    @csrf
    <x-access-control-ui::role-selector :options="$roles" />
</form>
<x-access-control-ui::user-roles :account="$account" return-destination="profile" />
<x-access-control-ui::user-direct-permissions :account="$account" return-destination="profile" />
<x-access-control-ui::user-effective-permissions :account="$account" />
