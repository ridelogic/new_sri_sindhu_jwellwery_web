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

    <!-- Payment Notifications -->
    <div class="header-notifications" id="notifBell">
        <button type="button" class="notif-bell-btn" aria-label="Notifications">
            <i class="fa fa-bell"></i>
            <span class="notif-badge" id="notifBadge" style="{{ ($unreadNotificationCount ?? 0) > 0 ? '' : 'display:none;' }}">{{ $unreadNotificationCount ?? 0 }}</span>
        </button>

        <div class="notif-backdrop"></div>

        <div class="notif-dropdown">
            <div class="notif-dropdown-header">
                <strong>Payment Notifications</strong>
                <button type="button" id="notifMarkAllRead" class="notif-mark-all">Mark all read</button>
            </div>
            <div class="notif-list" id="notifList">
                <div class="notif-empty">Loading…</div>
            </div>
            <div class="notif-dropdown-footer">
                <a href="{{ route('admin.notifications.index') }}">View All Notifications</a>
            </div>
        </div>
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

    const bell = document.getElementById('notifBell');
    const badge = document.getElementById('notifBadge');
    const list = document.getElementById('notifList');
    const markAllBtn = document.getElementById('notifMarkAllRead');
    if (!bell) return;

    const csrfToken = '{{ csrf_token() }}';
    const urls = {
        recent: '{{ route('admin.notifications.recent') }}',
        unreadCount: '{{ route('admin.notifications.unread-count') }}',
        markRead: '{{ url('admin/notifications') }}',
        markAllRead: '{{ route('admin.notifications.read-all') }}',
    };

    function setBadge(count) {
        if (count > 0) {
            badge.textContent = count;
            badge.style.display = '';
        } else {
            badge.style.display = 'none';
        }
    }

    function formatMoney(value) {
        const n = parseFloat(value);
        return isNaN(n) ? '0.00' : n.toFixed(2);
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    function renderNotifications(items) {
        if (!items.length) {
            list.innerHTML = '<div class="notif-empty"><i class="fa fa-bell-slash"></i>No payment notifications yet</div>';
            return;
        }

        list.innerHTML = items.map(function (n) {
            const cardClass = n.is_read ? 'notif-card read' : 'notif-card unread';
            const when = n.paid_at ? new Date(n.paid_at).toLocaleString('en-IN', {
                day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit'
            }) : '';

            return '<div class="' + cardClass + '" data-id="' + n.id + '">' +
                '<div class="notif-card-head">' +
                    '<span class="notif-card-title"><i class="fa fa-circle-check"></i> New Payment Received</span>' +
                    (n.is_read ? '' : '<span class="notif-unread-dot" title="Unread"></span>') +
                '</div>' +
                '<div>' +
                    '<span class="notif-card-customer">' + escapeHtml(n.customer_name || 'Customer') + '</span>' +
                    (n.customer_mobile ? '<span class="notif-card-mobile">' + escapeHtml(n.customer_mobile) + '</span>' : '') +
                '</div>' +
                '<div class="notif-card-plan">' + escapeHtml(n.plan_name || '-') + '</div>' +
                '<div class="notif-card-rows">' +
                    '<div class="notif-card-row"><span class="label">Payment Amount</span><span class="value">₹' + formatMoney(n.amount) + '</span></div>' +
                    (n.credited_amount !== null && n.credited_amount !== undefined
                        ? '<div class="notif-card-row total"><span class="label">Net Gold Credit</span><span class="value">₹' + formatMoney(n.credited_amount) + '</span></div>'
                        : '') +
                    '<div class="notif-card-row"><span class="label">Gold Credited</span><span class="value">' + (n.credited_grams || '0.000000') + ' g</span></div>' +
                '</div>' +
                '<div class="notif-card-foot">' +
                    '<span class="notif-status-pill"><i class="fa fa-circle"></i> Successful</span>' +
                    '<span class="notif-card-time">' + when + '</span>' +
                '</div>' +
            '</div>';
        }).join('');

        list.querySelectorAll('.notif-card.unread').forEach(function (el) {
            el.addEventListener('click', function (e) {
                e.stopPropagation();
                const id = el.dataset.id;
                fetch(urls.markRead + '/' + id + '/read', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                }).then(function () {
                    el.classList.remove('unread');
                    el.classList.add('read');
                    const dot = el.querySelector('.notif-unread-dot');
                    if (dot) dot.remove();
                    refreshUnreadCount();
                });
            });
        });
    }

    function loadRecent() {
        fetch(urls.recent, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                setBadge(data.unread_count);
                renderNotifications(data.notifications || []);
            });
    }

    function refreshUnreadCount() {
        fetch(urls.unreadCount, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        })
            .then(function (res) { return res.json(); })
            .then(function (data) { setBadge(data.unread_count); });
    }

    bell.addEventListener('click', function (e) {
        e.stopPropagation();
        const wasActive = bell.classList.contains('active');
        bell.classList.toggle('active');
        if (!wasActive) {
            loadRecent();
        }
    });

    document.addEventListener('click', function () {
        bell.classList.remove('active');
    });

    if (markAllBtn) {
        markAllBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            fetch(urls.markAllRead, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
            }).then(function () {
                setBadge(0);
                list.querySelectorAll('.notif-card.unread').forEach(function (el) {
                    el.classList.remove('unread');
                    el.classList.add('read');
                    const dot = el.querySelector('.notif-unread-dot');
                    if (dot) dot.remove();
                });
            });
        });
    }

    // Light periodic refresh so the badge reflects new payments without a
    // full page reload, without being a heavy real-time system.
    setInterval(refreshUnreadCount, 30000);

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