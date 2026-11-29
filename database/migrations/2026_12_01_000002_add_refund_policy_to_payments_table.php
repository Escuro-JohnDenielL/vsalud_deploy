<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The refund terms shown at the payment step, and the acknowledgment that the
 * patron read them, stored with the payment itself.
 *
 * Everything is nullable so payments recorded before this change stay readable
 * and display as "not recorded" instead of pretending a policy applied.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (! Schema::hasColumn('payments', 'refund_policy_version')) {
                $table->string('refund_policy_version', 50)->nullable()->after('amount');
            }
            if (! Schema::hasColumn('payments', 'refund_policy_text')) {
                $table->text('refund_policy_text')->nullable()->after('refund_policy_version');
            }
            if (! Schema::hasColumn('payments', 'refundable_at_payment')) {
                $table->boolean('refundable_at_payment')->nullable()->after('refund_policy_text');
            }
            if (! Schema::hasColumn('payments', 'refundable_amount_at_payment')) {
                $table->decimal('refundable_amount_at_payment', 12, 2)->nullable()->after('refundable_at_payment');
            }
            if (! Schema::hasColumn('payments', 'event_date_at_payment')) {
                $table->date('event_date_at_payment')->nullable()->after('refundable_amount_at_payment');
            }
            if (! Schema::hasColumn('payments', 'refund_cutoff_date')) {
                $table->date('refund_cutoff_date')->nullable()->after('event_date_at_payment');
            }
            if (! Schema::hasColumn('payments', 'refund_acknowledged_at')) {
                $table->timestamp('refund_acknowledged_at')->nullable()->after('refund_cutoff_date');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            foreach ([
                'refund_policy_version',
                'refund_policy_text',
                'refundable_at_payment',
                'refundable_amount_at_payment',
                'event_date_at_payment',
                'refund_cutoff_date',
                'refund_acknowledged_at',
            ] as $column) {
                if (Schema::hasColumn('payments', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
