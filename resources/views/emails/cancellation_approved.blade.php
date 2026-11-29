<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Cancellation Approved</title>
</head>

<body style="margin:0; padding:24px 12px; background-color:#f5f2df; color:#004c3a; font-family:Inter, Arial, sans-serif; font-size:16px; line-height:1.5;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f5f2df" style="width:100%; border-collapse:collapse; background-color:#f5f2df; color:#004c3a;">
        <tr><td align="center" bgcolor="#f5f2df" style="background-color:#f5f2df; color:#004c3a;">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" bgcolor="#ffffff" style="width:100%; max-width:600px; border-collapse:collapse; background-color:#ffffff; color:#004c3a;">
                <tr><td bgcolor="#ffffff" style="padding:28px; background-color:#ffffff; color:#004c3a; font-family:Inter, Arial, sans-serif; font-size:16px; line-height:1.5;">

        <h2 style="margin:0 0 20px; background-color:#ffffff; color:#004c3a; font-family:Inter, Arial, sans-serif; font-size:22px; line-height:1.4;">Hi {{ $data['name'] }},</h2>

        <p style="margin:0 0 16px; background-color:#ffffff; color:#004c3a; font-size:16px; line-height:1.5;">
            Your cancellation request has been <strong style="background-color:#e7f1e8; color:#174c39;">approved</strong>.<br>
            The following reservation has been cancelled:
        </p>

        <h3 style="margin:24px 0 12px; background-color:#ffffff; color:#004c3a; font-family:Inter, Arial, sans-serif; font-size:18px; line-height:1.4;">Cancelled Reservation Details</h3>

        <ul style="margin:0 0 16px; padding:0; list-style:none; background-color:#ffffff; color:#004c3a; font-size:16px; line-height:1.5;">
            <li style="background-color:#ffffff; color:#004c3a;"> <strong>Reservation Code:</strong> {{ $data['tracking_code'] }}</li>
            <li style="background-color:#ffffff; color:#004c3a;"> <strong>Date:</strong> {{ $data['date'] }}</li>
            <li style="background-color:#ffffff; color:#004c3a;"> <strong>Time:</strong> {{ $data['time'] }}</li>
            <li style="background-color:#ffffff; color:#004c3a;"> <strong>Venue:</strong> {{ $data['venue'] }}</li>
            <li style="background-color:#ffffff; color:#004c3a;"> <strong>Event Type:</strong> {{ $data['event_type'] }}</li>
            <li style="background-color:#ffffff; color:#004c3a;"> <strong>Theme/Motif:</strong> {{ $data['theme_motif'] }}</li>
        </ul>

        @if(($data['refund_eligible'] ?? null) !== null)
            <h3 style="margin:24px 0 12px; background-color:#ffffff; color:#004c3a; font-family:Inter, Arial, sans-serif; font-size:18px; line-height:1.4;">Refund</h3>
            @if($data['refund_eligible'])
                <p style="margin:0 0 16px; padding:15px; background-color:#e7f1e8; color:#174c39; font-size:16px; line-height:1.5;">
                    <strong>Refundable:</strong> ₱{{ number_format((float) ($data['refund_amount'] ?? 0), 2) }} will be returned to you.
                    @if($data['refund_override'] ?? false)
                        This decision was reviewed and approved by our team.
                    @endif
                </p>
            @else
                <p style="margin:0 0 16px; padding:15px; background-color:#f8e7e7; color:#6b1d1d; font-size:16px; line-height:1.5;">
                    <strong>Non-refundable:</strong> the event is within the 30-day cutoff, so the amount paid is not refunded.
                    @if($data['refund_override'] ?? false)
                        This decision was reviewed and approved by our team.
                    @endif
                </p>
            @endif
            @if($data['refund_policy_text'] ?? null)
                <p style="margin:0 0 16px; background-color:#ffffff; color:#4b5563; font-size:14px; line-height:1.5;">
                    {{ $data['refund_policy_text'] }}
                </p>
            @endif
        @endif

        @if($data['admin_note'] ?? null)
            <h3 style="margin:24px 0 12px; background-color:#ffffff; color:#004c3a; font-family:Inter, Arial, sans-serif; font-size:18px; line-height:1.4;">Admin Note</h3>
            <p style="margin:0 0 16px; padding:15px; background-color:#e4eff8; color:#123d67; font-size:16px; line-height:1.5;">
                {{ $data['admin_note'] }}
            </p>
        @endif

        <p style="margin:24px 0 16px; background-color:#ffffff; color:#004c3a; font-size:16px; line-height:1.5;">
            If you have any questions, feel free to reply to this email or contact us directly.
        </p>

        <p style="margin:24px 0 0; background-color:#ffffff; color:#004c3a; font-size:16px; line-height:1.5;">
            Warm regards,<br>
            <strong>Events Team</strong>
        </p>
                </td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
