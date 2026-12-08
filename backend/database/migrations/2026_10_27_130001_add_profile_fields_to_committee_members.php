<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('committee_members', function (Blueprint $table) {
            $table->string('photo')->nullable()->after('role');
            $table->string('mobile', 10)->nullable()->after('photo');
            $table->string('email')->nullable()->after('mobile');
            $table->string('profession', 120)->nullable()->after('email');
            $table->string('address', 255)->nullable()->after('profession');
            $table->string('bio', 300)->nullable()->after('address');
            $table->boolean('show_contact')->default(false)->after('bio');
            $table->boolean('is_active')->default(true)->after('show_contact');
        });
    }

    public function down(): void
    {
        Schema::table('committee_members', function (Blueprint $table) {
            $table->dropColumn(['photo', 'mobile', 'email', 'profession', 'address', 'bio', 'show_contact', 'is_active']);
        });
    }
};
