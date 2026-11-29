<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The refund determination frozen when the patron asks to cancel.
 *
 * The approval screen reads this snapshot; an admin can override it, and the
 * override and its reason are kept next to it. Legacy requests stay null and
 * read as "not evaluated".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cancellation_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('cancellation_requests', 'refund_eligible')) {
                $table->boolean('refund_eligible')->nullable()->after('admin_note');
            }
            if (! Schema::hasColumn('cancellation_requests', 'refund_amount')) {
                $table->decimal('refund_amount', 12, 2)->nullable()->after('refund_eligible');
            }
            if (! Schema::hasColumn('cancellation_requests', 'event_date_at_request')) {
                $table->date('event_date_at_request')->nullable()->after('refund_amount');
            }
            if (! Schema::hasColumn('cancellation_requests', 'refund_cutoff_date')) {
                $table->date('refund_cutoff_date')->nullable()->after('event_date_at_request');
            }
            if (! Schema::hasColumn('cancellation_requests', 'refund_policy_version')) {
                $table->string('refund_policy_version', 50)->nullable()->after('refund_cutoff_date');
            }
            if (! Schema::hasColumn('cancellation_requests', 'refund_policy_text')) {
                $table->text('refund_policy_text')->nullable()->after('refund_policy_version');
            }
            if (! Schema::hasColumn('cancellation_requests', 'refund_evaluated_at')) {
                $table->timestamp('refund_evaluated_at')->nullable()->after('refund_policy_text');
            }
            if (! Schema::hasColumn('cancellation_requests', 'refund_override')) {
                $table->boolean('refund_override')->nullable()->after('refund_evaluated_at');
            }
            if (! Schema::hasColumn('cancellation_requests', 'refund_decision')) {
                $table->boolean('refund_decision')->nullable()->after('refund_override');
            }
            if (! Schema::hasColumn('cancellation_requests', 'refund_override_note')) {
                $table->text('refund_override_note')->nullable()->after('refund_override');
            }
        });
    }

    public function down(): void
    {
        Schema::table('cancellation_requests', function (Blueprint $table) {
            foreach ([
                'refund_eligible',
                'refund_amount',
                'event_date_at_request',
                'refund_cutoff_date',
                'refund_policy_version',
                'refund_policy_text',
                'refund_evaluated_at',
                'refund_override',
                'refund_decision',
                'refund_override_note',
            ] as $column) {
                if (Schema::hasColumn('cancellation_requests', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
