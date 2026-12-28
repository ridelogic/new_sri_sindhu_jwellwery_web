<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('siteinfo', function (Blueprint $table) {
            $table->string('company_name')->nullable()->after('id');
            $table->text('company_description')->nullable()->after('company_name');
            $table->text('footer_description')->nullable()->after('company_description');

            $table->string('primary_mobile', 20)->nullable()->after('footer_description');
            $table->string('secondary_mobile', 20)->nullable()->after('primary_mobile');
            $table->string('whatsapp_number', 20)->nullable()->after('secondary_mobile');
            $table->string('email')->nullable()->after('whatsapp_number');
            $table->text('office_address')->nullable()->after('email');
            $table->string('maps_url')->nullable()->after('office_address');

            $table->string('facebook_url')->nullable()->after('maps_url');
            $table->string('instagram_url')->nullable()->after('facebook_url');
            $table->string('youtube_url')->nullable()->after('instagram_url');
            $table->string('linkedin_url')->nullable()->after('youtube_url');

            $table->string('playstore_url')->nullable()->after('linkedin_url');
            $table->string('appstore_url')->nullable()->after('playstore_url');
        });
    }

    public function down(): void
    {
        Schema::table('siteinfo', function (Blueprint $table) {
            $table->dropColumn([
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
            ]);
        });
    }
};
