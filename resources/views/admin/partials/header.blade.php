<header class="header header-full">


   <div class="header-left">

    <!-- Mobile sidebar toggle -->
    <button type="button" class="sidebar-toggle-btn" id="sidebarToggle" aria-label="Toggle navigation">
        <i class="fa fa-bars"></i>
    </button>

    <!-- Logo -->
    <div class="header-logo">
        <img src="{{ $siteSettings->logo_image ? asset($siteSettings->logo_image) : asset('images/logo.png') }}" alt="Logo">
    </div>

    <!-- Company Name -->
    <h4>
        {{ $siteSettings->company_name ?: 'Sri Sindhu Nagaimaligai' }}
    </h4>

</div>

    <div class="header-right">

    <!-- Quick Actions -->
    <div class="header-actions">
        <a href="{{ route('admin.customers.create') }}" class="quick-action-btn">
            <i class="fa fa-user-plus"></i> <span class="quick-action-label">Add Customer</span>
        </a>
        <a href="{{ route('admin.payments.add.form') }}" class="quick-action-btn">
            <i class="fa fa-money-bill-wave"></i> <span class="quick-action-label">Add Payment</span>
        </a>
    </div>

    <!-- Profile -->
    <div class="header-profile" id="profileToggle">
        <img src="{{ asset('images/logo.png') }}" alt="Admin" class="profile-avatar">
        <span class="admin-name">
            {{ session('admin.name', 'Admin') }} <i class="fa fa-caret-down"></i>
        </span>

        <div class="profile-dropdown">
            <div class="profile-card">
                <strong>{{ session('admin.name', 'Admin') }}</strong>
                <small>{{ session('admin.role') === 'super_admin' ? 'Super Admin' : 'Admin' }}</small>

                <hr>

                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="logout-btn">
                        <i class="fa fa-right-from-bracket"></i> Logout
                    </button>
                </form>
            </div>
        </div>
    </div>

    </div>

</header>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const profile = document.getElementById('profileToggle');

    profile.addEventListener('click', function (e) {
        e.stopPropagation();
        profile.classList.toggle('active');
    });

    document.addEventListener('click', function () {
        profile.classList.remove('active');
    });

});

document.addEventListener('DOMContentLoaded', function () {

    const toggleBtn = document.getElementById('sidebarToggle');
    const backdrop = document.getElementById('sidebarBackdrop');

    if (!toggleBtn) return;

    function closeSidebar() {
        document.body.classList.remove('sidebar-open');
    }

    toggleBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        document.body.classList.toggle('sidebar-open');
    });

    if (backdrop) {
        backdrop.addEventListener('click', closeSidebar);
    }

});
</script>