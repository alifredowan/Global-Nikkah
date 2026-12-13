<?php

use App\Models\PlatformSetting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Turn off the demo payment option, which previously shipped enabled and let anyone
     * activate a paid plan without paying. Administrators can re-enable it deliberately.
     */
    public function up(): void
    {
        PlatformSetting::set('simulated_payment_enabled', false, 'boolean', 'payment', 'Allow Developer / Demo Mode payment option on checkout');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
