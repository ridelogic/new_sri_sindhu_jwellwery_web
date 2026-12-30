<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteInfo extends Model
{
    protected $table = 'siteinfo';

    protected $fillable = [
        'gold_rate',
        'gold_rate_updated_at',
        'gold_rate_22k',
        'gold_rate_22k_updated_at',
        'gold_rate_24k',
        'gold_rate_24k_updated_at',
        'silver_rate',
        'silver_rate_updated_at',
        'gold_selling_price',
        'silver_selling_price',
        'payment_calculation_mode',
        'logo_image',
        'banner_image',
        'banner_image1',
        'banner_image2',
        'banner_image3',
        'splash_image',

        // Website settings
        'company_name',
        'company_description',
        'footer_description',
        'primary_mobile',
        'secondary_mobile',
        'whatsapp_number',
        'email',
        'office_address',
        'maps_url',
        'facebook_url',
        'instagram_url',
        'youtube_url',
        'linkedin_url',
        'playstore_url',
        'appstore_url',
    ];

    protected $casts = [
        'gold_rate_updated_at' => 'datetime',
        'gold_rate_22k_updated_at' => 'datetime',
        'gold_rate_24k_updated_at' => 'datetime',
        'silver_rate_updated_at' => 'datetime',
    ];

    /**
     * wa.me link built from the stored WhatsApp number (digits only).
     */
    public function getWhatsappLinkAttribute(): ?string
    {
        if (empty($this->whatsapp_number)) {
            return null;
        }

        return 'https://wa.me/' . preg_replace('/\D/', '', $this->whatsapp_number);
    }
}
