<nav class="admin-nav" aria-label="Navigation d’administration">
    <a class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif href="{{ route('admin.dashboard') }}">Vue d’ensemble</a>
    <a class="{{ request()->routeIs('admin.categories.*') ? 'active' : '' }}" @if(request()->routeIs('admin.categories.*')) aria-current="page" @endif href="{{ route('admin.categories.index') }}">Catégories</a>
    <a class="{{ request()->routeIs('admin.products.*') ? 'active' : '' }}" @if(request()->routeIs('admin.products.*')) aria-current="page" @endif href="{{ route('admin.products.index') }}">Produits</a>
    <a class="{{ request()->routeIs('admin.promotions.*') ? 'active' : '' }}" @if(request()->routeIs('admin.promotions.*')) aria-current="page" @endif href="{{ route('admin.promotions.index') }}">Promotions</a>
    <a class="{{ request()->routeIs('admin.customers.*') ? 'active' : '' }}" @if(request()->routeIs('admin.customers.*')) aria-current="page" @endif href="{{ route('admin.customers.index') }}">Clients</a>
    <a class="{{ request()->routeIs('secretary.orders.*') ? 'active' : '' }}" @if(request()->routeIs('secretary.orders.*')) aria-current="page" @endif href="{{ route('secretary.orders.index') }}">Commandes</a>
    <a class="{{ request()->routeIs('admin.payments.*') ? 'active' : '' }}" @if(request()->routeIs('admin.payments.*')) aria-current="page" @endif href="{{ route('admin.payments.index') }}">Paiements</a>
    <a class="{{ request()->routeIs('admin.activity-logs.*') ? 'active' : '' }}" @if(request()->routeIs('admin.activity-logs.*')) aria-current="page" @endif href="{{ route('admin.activity-logs.index') }}">Journal de sécurité</a>
    <a class="{{ request()->routeIs('staff.notifications.*') ? 'active' : '' }} staff-nav-alert" @if(request()->routeIs('staff.notifications.*')) aria-current="page" @endif href="{{ route('staff.notifications.index') }}">
        Notifications
        @if(($staffUnreadNotifications ?? 0) > 0)<span aria-label="{{ $staffUnreadNotifications }} notification(s) non lue(s)">{{ $staffUnreadNotifications > 99 ? '99+' : $staffUnreadNotifications }}</span>@endif
    </a>
    <a href="{{ route('catalog.index') }}">Menu public <span aria-hidden="true">↗</span><span class="visually-hidden"> (nouvelle vue)</span></a>
</nav>
