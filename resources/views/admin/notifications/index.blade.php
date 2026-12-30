@extends('admin.layouts.master')

@section('content')

    <div class="page-container">
    <div class="scheme-card">

        <div class="scheme-header d-flex justify-content-between align-items-center">
            <h2><i class="fa fa-bell"></i> Payment Notifications</h2>
            <form method="POST" action="{{ route('admin.notifications.read-all') }}">
                @csrf
                <button type="submit" class="btn btn-outline-primary btn-sm">
                    <i class="fa fa-check-double"></i> Mark all read
                </button>
            </form>
        </div>

        @if(session('success'))
            <div class="alert alert-success mt-3">{{ session('success') }}</div>
        @endif

        <div class="table-responsive mt-3">
        <table class="table scheme-table notif-table">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Plan</th>
                    <th class="text-end">Payment Amount</th>
                    <th class="text-end">Gateway Fee</th>
                    <th class="text-end">GST</th>
                    <th class="text-end">Net Gold Credit</th>
                    <th class="text-end">Grams</th>
                    <th>Reference</th>
                    <th>Paid On</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>

            <tbody>
                @forelse($notifications as $n)
                    <tr class="{{ $n->is_read ? '' : 'notif-row-unread' }}">
                        <td>
                            <div class="notif-row-customer">
                                @if(!$n->is_read)
                                    <span class="notif-unread-dot" title="Unread"></span>
                                @endif
                                <strong>{{ $n->customer_name ?: '-' }}</strong>
                            </div>
                            @if($n->customer_mobile)
                                <small class="text-muted">{{ $n->customer_mobile }}</small>
                            @endif
                        </td>
                        <td>{{ $n->plan_name }}</td>
                        <td class="text-end notif-amount">₹ {{ number_format($n->amount, 2) }}</td>
                        <td class="text-end text-muted">{{ $n->gateway_fee !== null ? '₹ ' . number_format($n->gateway_fee, 2) : '-' }}</td>
                        <td class="text-end text-muted">{{ $n->gateway_gst !== null ? '₹ ' . number_format($n->gateway_gst, 2) : '-' }}</td>
                        <td class="text-end notif-amount notif-amount-success">{{ $n->credited_amount !== null ? '₹ ' . number_format($n->credited_amount, 2) : '-' }}</td>
                        <td class="text-end">{{ $n->credited_grams }} g</td>
                        <td><small>{{ $n->payment_reference ?? '-' }}</small></td>
                        <td><small>{{ $n->paid_at ? \Carbon\Carbon::parse($n->paid_at)->format('d M Y, h:i A') : '-' }}</small></td>
                        <td>
                            <span class="notif-status-pill"><i class="fa fa-circle"></i> Successful</span>
                        </td>
                        <td>
                            @if(!$n->is_read)
                                <form method="POST" action="{{ route('admin.notifications.read', $n->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">Mark read</button>
                                </form>
                            @else
                                <span class="text-muted"><i class="fa fa-check"></i> Read</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center py-5 text-muted">
                            <i class="fa fa-bell-slash" style="font-size: 26px; color: var(--hairline); display:block; margin-bottom: 10px;"></i>
                            No payment notifications yet
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>

        <div class="pagination-wrapper mt-4">
            {{ $notifications->links('pagination::bootstrap-5') }}
        </div>

    </div>
    </div>

@endsection
