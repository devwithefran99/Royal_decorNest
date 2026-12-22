<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Customers sign in with a mobile number OR an email (the website form asks for
 * "Mobile number or email"), so email becomes optional and phone unique.
 * Admins can block an account, and we remember the last sign-in.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->unique('phone');
            $table->timestamp('last_login_at')->nullable()->after('remember_token');
            $table->timestamp('blocked_at')->nullable()->after('last_login_at');
            $table->string('block_reason')->nullable()->after('blocked_at');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
            $table->dropColumn(['last_login_at', 'blocked_at', 'block_reason']);
            $table->dropUnique(['phone']);
            $table->string('email')->nullable(false)->change();
        });
    }
};
