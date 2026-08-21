<nav class="secretary-nav" aria-label="Navigation du secrétariat">
    <a class="{{ request()->routeIs('secretary.dashboard') ? 'active' : '' }}" @if(request()->routeIs('secretary.dashboard')) aria-current="page" @endif href="{{ route('secretary.dashboard') }}">Vue d'ensemble</a>
    <a class="{{ request()->routeIs('secretary.orders.*') ? 'active' : '' }}" @if(request()->routeIs('secretary.orders.*')) aria-current="page" @endif href="{{ route('secretary.orders.index') }}">File des commandes</a>
    <a class="{{ request()->routeIs('staff.notifications.*') ? 'active' : '' }} staff-nav-alert" @if(request()->routeIs('staff.notifications.*')) aria-current="page" @endif href="{{ route('staff.notifications.index') }}">
        Notifications
        @if(($staffUnreadNotifications ?? 0) > 0)<span aria-label="{{ $staffUnreadNotifications }} notification(s) non lue(s)">{{ $staffUnreadNotifications > 99 ? '99+' : $staffUnreadNotifications }}</span>@endif
    </a>
    <a href="{{ route('catalog.index') }}">Menu public <span aria-hidden="true">↗</span></a>
</nav>
