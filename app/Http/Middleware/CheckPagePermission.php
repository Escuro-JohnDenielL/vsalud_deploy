<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class CheckPagePermission
{
    /**
     * Page slug mapping: route name → permission slug.
     * Add new admin routes here as they are created.
     */
    const ROUTE_PAGE_MAP = [
        'admin.home'           => 'packages',
        'admin.reserve.create' => 'reservations',
        'admin.reserve.store'  => 'reservations',
        'admin.inquiry'        => ['reservations', 'inquiries', 'reserve-logs'],
        'admin.reserve-logs'   => ['reservations', 'inquiries', 'reserve-logs'],
        'admin.reserve-logs.export' => 'reserve-logs',
        // Merged Reservations panel. Viewing needs any of the three legacy
        // slugs so that nobody loses access in the merge; the destructive
        // actions keep their own slug below.
        'admin.reservations.index'   => ['reservations', 'inquiries', 'reserve-logs'],
        'admin.reservations.history' => ['reservations', 'inquiries', 'reserve-logs'],
        'admin.reservations.export'  => 'reservations',
        'admin.report'         => 'reports',
        'admin.report.export'  => 'reports',
        'admin.feedback'       => 'feedback',
        'admin.feedback.destroy' => 'feedback',
        'admin.feedback.bulk-destroy' => 'feedback',
        'admin.reviews.approval' => 'feedback',
        // Package CRUD
        'admin.packages.destroy' => 'packages',
        'admin.packages.store'   => 'packages',
        // Venue galleries are part of package management
        'admin.venues'                => 'packages',
        'admin.venues.store'          => 'packages',
        'admin.venues.update'         => 'packages',
        'admin.venues.destroy'        => 'packages',
        'admin.venues.photos.store'   => 'packages',
        'admin.venues.photos.destroy' => 'packages',
        'admin.venues.photos.bulk-destroy' => 'packages',
        'admin.venues.photos.cover'   => 'packages',
        // Inquiry sub-routes
        'admin.inquiry.store'  => 'inquiries',
        'admin.inquiries.update-status' => ['inquiries', 'reservations'],
        'admin.inquiries.draft-reply' => 'inquiries',
        // Reports data endpoints
        'admin.inquiry.data'     => 'reports',
        'admin.reservation.data' => 'reports',
        'admin.theme.data'       => 'reports',
        'admin.event-type.data'  => 'reports',
        'admin.activities.all'   => 'reports',
        // Waitlist
        'admin.waitlist'         => 'waitlist',
        // Audit trail (every action of every admin)
        'admin.audit-logs'        => 'audit-logs',
        'admin.audit-logs.export' => 'audit-logs',
        'admin.audit-logs.show'   => 'audit-logs',
        // Availability calendar writes: restricted to admins who may manage reservations
        'admin.availability.index'           => 'reservations',
        'admin.availability.toggle'          => 'reservations',
        'admin.availability.remove-override' => 'reservations',
        // Reservation sub-routes (detail, total, status, delete, AI brief)
        'admin.reservations.show'     => 'reservations',
        'admin.reservations.total'    => 'reservations',
        'admin.reservations.status'   => 'reservations',
        'admin.reservations.delete'   => 'reservations',
        'admin.reservations.ai-brief' => 'reservations',
        // Reports data endpoint used by the dashboard charts
        'admin.report.data'       => 'reports',
        // Payment logs, receipts and status changes
        'admin.payment-logs'      => 'payment-logs',
        'admin.receipts.show'     => 'payment-logs',
        'admin.payments.status'   => 'payment-logs',
        // Cancellation requests
        'admin.cancellations'         => 'cancellations',
        'admin.cancellations.approve' => 'cancellations',
        'admin.cancellations.deny'    => 'cancellations',
        // Incident logs
        'admin.incident-logs'         => 'incident-logs',
        'admin.incident-logs.store'   => 'incident-logs',
        'admin.incident-logs.show'    => 'incident-logs',
        'admin.incident-logs.update'  => 'incident-logs',
        'admin.incident-logs.destroy' => 'incident-logs',
        // Payment settings keep their own slug: mapping them to payment-logs
        // would let the View Only preset rewrite the payment QR codes.
        'admin.payment-settings'        => 'payment-settings',
        'admin.payment-settings.update' => 'payment-settings',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $admin = $request->user('admin');

        if (!$admin) {
            abort(403, 'Unauthenticated.');
        }

        // Super admin bypasses all permission checks
        if ($admin->role === 'super_admin') {
            return $next($request);
        }

        // Profile page is always accessible
        if ($request->route()?->getName() === 'admin.profile') {
            return $next($request);
        }

        // IT management is super_admin only (already gated by role middleware)
        if (str_starts_with($request->path(), 'admin/it')) {
            return $next($request);
        }

        // Look up the page slug(s) for this route. A route may accept any one
        // of several slugs (the merged panel is reachable through each legacy
        // page permission); every other route maps to a single slug.
        $routeName = $request->route()?->getName();
        $pageSlug = self::ROUTE_PAGE_MAP[$routeName] ?? null;

        if (!$pageSlug) {
            // Route not in the map — allow (or log warning)
            return $next($request);
        }

        $pageSlugs = array_values((array) $pageSlug);

        // Check if this admin has explicit permission for this page
        $hasPermission = \App\Models\AdminPagePermission::where('admin_id', $admin->admin_id)
            ->whereIn('page_slug', $pageSlugs)
            ->exists();

        if (!$hasPermission) {
            $this->logDeniedAccess($request, $admin, implode(' or ', $pageSlugs));

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied. You do not have permission for this page.',
                ], 403);
            }

            return redirect()->route('admin.profile')
                ->with('error', 'You do not have permission to access that page.');
        }

        return $next($request);
    }

    /**
     * Being refused a page is security-relevant, so it is written to the audit
     * trail even though the page itself was never reached. Also stops
     * LogAdminActivity from recording the redirect as a successful action.
     */
    private function logDeniedAccess(Request $request, $admin, string $pageSlug): void
    {
        try {
            $routeName = $request->route()?->getName();

            ActivityLog::create([
                'admin_id' => $admin->admin_id,
                'activity_type' => 'Access Denied',
                'category' => 'security',
                'route_name' => $routeName ? Str::limit($routeName, 150, '') : null,
                'http_method' => $request->method(),
                'subject' => Str::limit('Page: ' . $pageSlug, 191, ''),
                'description' => sprintf(
                    'Admin %s %s was denied access to the "%s" page (%s /%s)',
                    $admin->f_name,
                    $admin->l_name,
                    $pageSlug,
                    $request->method(),
                    $request->path()
                ),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
