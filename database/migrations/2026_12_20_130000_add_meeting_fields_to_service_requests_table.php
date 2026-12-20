<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->string('meeting_url', 500)->nullable();
            $table->timestamp('meeting_at')->nullable();
            $table->timestamp('reschedule_requested_at')->nullable();
            $table->text('reschedule_note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropColumn(['meeting_url', 'meeting_at', 'reschedule_requested_at', 'reschedule_note']);
        });
    }
};
