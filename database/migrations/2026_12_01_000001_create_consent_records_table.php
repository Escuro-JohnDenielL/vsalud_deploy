<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Durable evidence of a patron's Data Privacy Act consent.
 *
 * One row is written per successful submission, so an abandoned form leaves no
 * row behind. The consent instant, the notice version and the technical data
 * captured at that moment (IP, user-agent) are stored together: that is what
 * proves *who* agreed, *to what*, and *when*.
 *
 * No foreign keys on purpose. A deleted reservation must not delete the consent
 * that covered it, and the ids are kept as plain integers for the same reason.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consent_records', function (Blueprint $table) {
            $table->integer('consent_id', true);
            $table->string('form_key', 50)->index();
            $table->string('notice_version', 50)->index();
            $table->timestamp('consented_at')->useCurrent();
            $table->timestamp('expires_at')->nullable()->index();
            $table->integer('patron_id')->nullable()->index();
            $table->integer('inquiry_id')->nullable()->index();
            $table->integer('payment_id')->nullable()->index();
            $table->string('subject_email', 255)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consent_records');
    }
};
