@extends('admin.layouts.master')

@section('content')
    {{-- Back Button --}}
    <div class="scheme-header mb-3">
        <a href="{{ route('admin.schemes') }}" class="btn-gold">Back to List</a>
    </div>

    <div class="schemeinfo-card">
        <div class="card p-4">
            <h2 class="mb-4">Scheme Details</h2>

            <div class="row">
                @if($scheme->plan_name)
                    <div class="col-md-6 mb-3">
                        <span class="field-label d-block">Plan Name</span>
                        <span class="field-value d-block">{{ $scheme->plan_name }}</span>
                    </div>
                @endif

                @if($scheme->scheme_type == 'Saving')
                    <div class="col-md-6 mb-3">
                        <span class="field-label d-block">Scheme Type</span>
                        <span class="field-value d-block">{{ ucfirst($scheme->scheme_type) }}</span>
                    </div>
                @elseif($scheme->scheme_type == 'Exchange')
                     <div class="col-md-6 mb-3">
                        <span class="field-label d-block">Scheme Type</span>
                        <span class="field-value d-block">{{ ucfirst($scheme->scheme_type) }}</span>
                    </div>
                    <div class="col-md-6 mb-3">
                        <span class="field-label d-block">Exchange Type</span>
                        <span class="field-value d-block">{{ $scheme->exchange_type }}</span>
                    </div>
                @endif

                @if($scheme->saving_frequency)
                    <div class="col-md-6 mb-3">
                        <span class="field-label d-block">Plan Tenure Unit</span>
                        <span class="field-value d-block">{{ $scheme->plan_tenure_unit }}</span>
                    </div>
                @endif

                 @if($scheme->max_tenure)
                    <div class="col-md-6 mb-3">
                        <span class="field-label d-block">Maximum Tenure</span>
                        <span class="field-value d-block">{{ $scheme->max_tenure }}</span>
                    </div>
                @endif

                @if($scheme->min_amount || $scheme->min_gold)
                    <div class="col-md-6 mb-3">
                        <span class="field-label d-block">Minimum Amount/Gold</span>
                        <span class="field-value d-block">
                            @if(!empty($scheme->min_amount) && $scheme->min_amount > 0)
                                ₹{{ number_format($scheme->min_amount, 2) }}
                            @elseif(!empty($scheme->min_gold))
                                {{ number_format($scheme->min_gold, 2) }} g
                            @endif
                        </span>
                    </div>
                @endif

                @if($scheme->max_amount || $scheme->max_gold)
                    <div class="col-md-6 mb-3">
                        <span class="field-label d-block">Maximum Amount/Gold</span>
                        <span class="field-value d-block">
                            @if(!empty($scheme->max_amount) && $scheme->max_amount > 0)
                                ₹{{ number_format($scheme->max_amount, 2) }}
                            @elseif(!empty($scheme->max_gold))
                                {{ number_format($scheme->max_gold, 2) }} g
                            @endif
                        </span>
                    </div>
                @endif

               

                @if($scheme->bonus_applicable)
                    <div class="col-md-6 mb-3">
                        <span class="field-label d-block">Bonus Applicable</span>
                        <span class="field-value d-block">{{ ucfirst($scheme->bonus_applicable) }}</span>
                    </div>
                @endif

                @if($scheme->bonus_type)
                    <div class="col-md-6 mb-3">
                        <span class="field-label d-block">Bonus Type</span>
                        <span class="field-value d-block">{{ $scheme->bonus_type }}</span>
                    </div>
                @endif

                @if($scheme->gift_description)
                    <div class="col-md-6 mb-3">
                        <span class="field-label d-block">Gift Description</span>
                        <span class="field-value d-block">{{ $scheme->gift_description }}</span>
                    </div>
                @endif

                @if($scheme->bonus_value)
                    <div class="col-md-6 mb-3">
                        <span class="field-label d-block"> Discount on wastage(%)</span>
                        <span class="field-value d-block">{{ $scheme->bonus_value }}</span>
                    </div>
                @endif

                @if($scheme->output_type)
                    <div class="col-md-6 mb-3">
                        <span class="field-label d-block">Output Type</span>
                        <span class="field-value d-block">{{ $scheme->output_type }}</span>
                    </div>
                @endif

                @if($scheme->early_exit_allowed)
                    <div class="col-md-6 mb-3">
                        <span class="field-label d-block">Early Exit Allowed</span>
                        <span class="field-value d-block">{{ ucfirst($scheme->early_exit_allowed) }}</span>
                    </div>
                @endif

                @if($scheme->lock_in_period)
                    <div class="col-md-6 mb-3">
                        <span class="field-label d-block">Lock-in Period</span>
                        <span class="field-value d-block">{{ $scheme->lock_in_period }}</span>
                    </div>
                @endif

                @if($scheme->plan_status)
                    <div class="col-md-6 mb-3">
                        <span class="field-label d-block">Status</span>
                        <span class="field-value d-block">{{ $scheme->plan_status === 'Active' ? 'Active' : 'Inactive' }}</span>
                    </div>
                @endif

                @if($scheme->created_at)
                    <div class="col-md-6 mb-3">
                        <span class="field-label d-block">Created At</span>
                        <span class="field-value d-block">{{ $scheme->created_at->format('d-m-Y') }}</span>
                    </div>
                @endif

            </div>
        </div>
    </div>

@endsection