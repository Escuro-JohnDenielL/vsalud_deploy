<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Downpayment percentage
    |--------------------------------------------------------------------------
    |
    | The share of the reservation total that the "half" receipt represents.
    | The patron form labels it as the downpayment, and the payment log uses it
    | to decide when "Downpayment received" turns into "Fully paid".
    |
    */

    'downpayment_percent' => (int) env('PAYMENT_DOWNPAYMENT_PERCENT', 25),

    /*
    |--------------------------------------------------------------------------
    | Refund policy
    |--------------------------------------------------------------------------
    |
    | The single place the cutoff lives. A payment is refundable only when the
    | event is MORE than this many days away: 31 days -> refundable, exactly 30
    | days or fewer -> non-refundable (cancellation still allowed). Changing the
    | env value changes the rule everywhere at once: the disclaimer shown at the
    | payment step, the snapshot stored with each payment, the cancellation
    | determination and the admin screens.
    |
    | `refund_policy_version` is stored with every acknowledgment so the exact
    | wording a patron agreed to can be produced later. Bump it when the wording
    | changes.
    |
    */

    'refund_cutoff_days' => (int) env('PAYMENT_REFUND_CUTOFF_DAYS', 30),

    'refund_policy_version' => (string) env('PAYMENT_REFUND_POLICY_VERSION', 'refund-2026-12'),

];
