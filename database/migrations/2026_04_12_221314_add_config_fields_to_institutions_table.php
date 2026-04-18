<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutions', function (Blueprint $table) {
            $table->text('address')->nullable()->after('name');
            $table->string('phone')->nullable()->after('address');
            $table->string('contact_email')->nullable()->after('phone');
            $table->text('description')->nullable()->after('contact_email');
            $table->json('notification_settings')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('institutions', function (Blueprint $table) {
            $table->dropColumn(['address', 'phone', 'contact_email', 'description', 'notification_settings']);
        });
    }
};
