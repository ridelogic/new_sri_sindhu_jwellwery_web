<aside class="sidebar">

    <nav class="sidebar-menu">

        <a href="{{ route('admin.dashboard') }}" class="menu-btn {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
            <i class="fa fa-home"></i> Dashboard
        </a>

        <a href="{{ route('admin.schemes') }}" class="menu-btn {{ request()->routeIs('admin.schemes*') ? 'is-active' : '' }}">
            <i class="fa fa-list"></i> Scheme Management
        </a>

        @if(session('admin.role') === 'super_admin')
            <a href="{{ route('admin.rates') }}" class="menu-btn {{ request()->routeIs('admin.rates*') ? 'is-active' : '' }}">
                <i class="fa fa-coins"></i> Daily Rates
            </a>
        @endif

        <!-- CUSTOMER MANAGEMENT DROPDOWN -->
        @php
            $userSectionActive = request()->routeIs(
                'admin.users', 'admin.reports.profile', 'admin.customer.schemes',
                'admin.reports.payment-history', 'admin.customers.*', 'admin.upi.*', 'admin.payments.*'
            );
        @endphp
        <div class="menu-dropdown {{ $userSectionActive ? 'active' : '' }}" id="userMenuToggle">

            <a href="javascript:void(0)" class="menu-btn {{ $userSectionActive ? 'is-active' : '' }}">
                <i class="fa fa-users"></i> Customer Management
                <i class="fa fa-caret-down"></i>
            </a>

            <div class="menu-dropdown-content">

                <a href="{{ route('admin.users') }}" class="{{ request()->routeIs('admin.users', 'admin.reports.profile') ? 'is-active' : '' }}">
                    <i class="fa fa-user"></i> Customer List
                </a>

                <a href="{{ route('admin.customers.create') }}" class="{{ request()->routeIs('admin.customers.create') ? 'is-active' : '' }}">
                    <i class="fa fa-user-plus"></i> Add Customer
                </a>

                <a href="{{ route('admin.customers.enroll.form') }}" class="{{ request()->routeIs('admin.customers.enroll.form') ? 'is-active' : '' }}">
                    <i class="fa fa-layer-group"></i> Scheme Enrollment
                </a>

                <a href="{{ route('admin.payments.add.form') }}" class="{{ request()->routeIs('admin.payments.add.form') ? 'is-active' : '' }}">
                    <i class="fa fa-money-bill-wave"></i> Add Payment
                </a>

                <a href="{{ route('admin.upi.verifications') }}" class="{{ request()->routeIs('admin.upi.*') ? 'is-active' : '' }}">
                    <i class="fa fa-check-double"></i> UPI Verification
                    @php
                        $pendingUpiCount = \App\Models\SchemePayment::where('payment_type', 'upi')->where('payment_status', 0)->count();
                    @endphp
                    @if($pendingUpiCount > 0)
                        <span class="badge bg-warning text-dark">{{ $pendingUpiCount }}</span>
                    @endif
                </a>

                <a href="{{ route('admin.customer.schemes') }}" class="{{ request()->routeIs('admin.customer.schemes') ? 'is-active' : '' }}">
                    <i class="fa fa-list-check"></i> Customer Schemes List
                </a>

                <a href="{{ route('admin.reports.payment-history') }}" class="{{ request()->routeIs('admin.reports.payment-history') ? 'is-active' : '' }}">
                    <i class="fa fa-clock-rotate-left"></i> User Payment History
                </a>

            </div>
        </div>

        <a href="{{ route('admin.exchange.approval') }}" class="menu-btn {{ request()->routeIs('admin.exchange.*') ? 'is-active' : '' }}">
            <i class="fa fa-coins"></i> Exchange Scheme Approval
        </a>

        <!-- GOLDEN FAMILY CLUB DROPDOWN -->
        @php
            $gfcSectionActive = request()->routeIs('admin.gfc.*');
        @endphp
        <div class="menu-dropdown {{ $gfcSectionActive ? 'active' : '' }}" id="gfcMenuToggle">

            <a href="javascript:void(0)" class="menu-btn {{ $gfcSectionActive ? 'is-active' : '' }}">
                <i class="fa fa-star"></i> Golden Family Club
                <i class="fa fa-caret-down"></i>
            </a>

            <div class="menu-dropdown-content">

                <a href="{{ route('admin.gfc.dashboard') }}" class="{{ request()->routeIs('admin.gfc.dashboard') ? 'is-active' : '' }}">
                    <i class="fa fa-gauge"></i> GFC Dashboard
                </a>

                <a href="{{ route('admin.gfc.customers') }}" class="{{ request()->routeIs('admin.gfc.customers', 'admin.gfc.customers.show', 'admin.gfc.customers.edit') ? 'is-active' : '' }}">
                    <i class="fa fa-address-book"></i> GFC Customer Management
                </a>

                <a href="{{ route('admin.gfc.customers.create') }}" class="{{ request()->routeIs('admin.gfc.customers.create') ? 'is-active' : '' }}">
                    <i class="fa fa-user-plus"></i> Add GFC Customer
                </a>

                <a href="{{ route('admin.gfc.members') }}" class="{{ request()->routeIs('admin.gfc.members') ? 'is-active' : '' }}">
                    <i class="fa fa-user-group"></i> Membership Management
                </a>

                <a href="{{ route('admin.gfc.purchases.create') }}" class="{{ request()->routeIs('admin.gfc.purchases.*') ? 'is-active' : '' }}">
                    <i class="fa fa-receipt"></i> Purchase Entry
                </a>

                <a href="{{ route('admin.gfc.reports') }}" class="{{ request()->routeIs('admin.gfc.reports') ? 'is-active' : '' }}">
                    <i class="fa fa-chart-column"></i> Purchase History
                </a>

                <a href="{{ route('admin.gfc.ledger') }}" class="{{ request()->routeIs('admin.gfc.ledger') ? 'is-active' : '' }}">
                    <i class="fa fa-list-ol"></i> Points Ledger
                </a>

                <a href="{{ route('admin.gfc.redemption.create') }}" class="{{ request()->routeIs('admin.gfc.redemption.*') ? 'is-active' : '' }}">
                    <i class="fa fa-coins"></i> Points Redemption
                </a>

                <a href="{{ route('admin.gfc.redemption-rules') }}" class="{{ request()->routeIs('admin.gfc.redemption-rules') ? 'is-active' : '' }}">
                    <i class="fa fa-gift"></i> Redemption Rules
                </a>

                <a href="{{ route('admin.gfc.reports.members') }}" class="{{ request()->routeIs('admin.gfc.reports.members') ? 'is-active' : '' }}">
                    <i class="fa fa-users-viewfinder"></i> Reports
                </a>

                @if(session('admin.role') === 'super_admin')
                    <a href="{{ route('admin.gfc.settings') }}" class="{{ request()->routeIs('admin.gfc.settings') ? 'is-active' : '' }}">
                        <i class="fa fa-percent"></i> Reward Percentage Settings
                    </a>
                @endif

            </div>
        </div>

        <a href="{{ route('admin.push.notification') }}" class="menu-btn {{ request()->routeIs('admin.push.notification') ? 'is-active' : '' }}">
            <i class="fa fa-bell"></i> Push Notification
        </a>

        <a href="{{ route('admin.settings') }}" class="menu-btn {{ request()->routeIs('admin.settings*') ? 'is-active' : '' }}">
            <i class="fa fa-gear"></i> Website Settings
        </a>

        @if(session('admin.role') === 'super_admin')
            <a href="{{ route('admin.admins') }}" class="menu-btn {{ request()->routeIs('admin.admins*') ? 'is-active' : '' }}">
                <i class="fa fa-user-shield"></i> Admin Accounts
            </a>
        @endif

    </nav>

</aside>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const userMenu = document.getElementById('userMenuToggle');

    userMenu.addEventListener('click', function (e) {
        e.stopPropagation();
        userMenu.classList.toggle('active');
    });

    const gfcMenu = document.getElementById('gfcMenuToggle');

    gfcMenu.addEventListener('click', function (e) {
        e.stopPropagation();
        gfcMenu.classList.toggle('active');
    });

    document.addEventListener('click', function () {
        userMenu.classList.remove('active');
        gfcMenu.classList.remove('active');
    });

});
</script>