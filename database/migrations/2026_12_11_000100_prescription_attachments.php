<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A handwritten prescription image uploaded by the doctor; its content is stored encrypted on disk (never public). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->string('attachment_path')->nullable()->after('published_at');
            $table->string('attachment_mime', 50)->nullable()->after('attachment_path');
            $table->string('attachment_name')->nullable()->after('attachment_mime');
        });
    }

    public function down(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropColumn(['attachment_path', 'attachment_mime', 'attachment_name']);
        });
    }
};
