<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Support\PaymentLedger;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class PaymentLogsController extends Controller
{
    /**
     * Display a listing of payment logs.
     */
    public function index(Request $request)
    {
        $rawSearch = $request->query('search', '');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';
        $searchNeedle = mb_strtolower($search);
        $groupedEntries = PaymentLedger::entries()
            ->filter(function (array $entry) use ($searchNeedle) {
                if ($searchNeedle === '') {
                    return true;
                }

                if ($entry['kind'] === 'reservation') {
                    $values = [$entry['reservation_code'], $entry['name'], $entry['email']];
                } else {
                    $payment = $entry['payment'];
                    $values = [$payment->reservation_code, $payment->full_name, $payment->email];
                }

                foreach ($values as $value) {
                    if ($value !== null && str_contains(mb_strtolower((string) $value), $searchNeedle)) {
                        return true;
                    }
                }

                return false;
            })
            ->values();

        $perPage = 10;
        $pageValue = $request->query('page', 1);
        $page = is_scalar($pageValue) && ctype_digit((string) $pageValue)
            ? max(1, (int) $pageValue)
            : 1;
        $payment_groups = new LengthAwarePaginator(
            $groupedEntries->forPage($page, $perPage)->values(),
            $groupedEntries->count(),
            $perPage,
            $page,
            ['path' => $request->url()]
        );
        $payment_groups->appends($request->except('page'));

        return view('admin.payment-logs', compact('payment_groups', 'search'));
    }

    /**
     * Stream a payment receipt (image or PDF) directly from the storage disk.
     *
     * Reads through the Storage facade instead of serving the /storage URL, so
     * the receipt always stays behind admin auth. New receipts go to the public
     * disk (Railway volume mounted at /var/www/storage/app/public), with R2 and
     * the private local disk as fallbacks for older rows. Receipts are tied to
     * a Payment row in the DB.
     */
    public function showReceipt(Payment $payment)
    {
        $path = $payment->receipt_path;

        if (! $path) {
            abort(404, 'Receipt file not found.');
        }

        // Check the public disk first (fastest, same server, and where new
        // uploads go), then R2 and the private local disk, so past rows still
        // resolve and one disk failing never 500s the request.
        foreach (['public', 'r2', 'local'] as $diskName) {
            try {
                /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
                $disk = Storage::disk($diskName);

                if ($disk->exists($path)) {
                    $mime = $disk->mimeType($path) ?: 'application/octet-stream';

                    return $disk->response($path, null, [
                        'Content-Type' => $mime,
                        'X-Content-Type-Options' => 'nosniff',
                        'Content-Disposition' => 'inline',
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning("Receipt lookup failed on disk [{$diskName}]: " . $e->getMessage());
                continue;
            }
        }

        abort(404, 'Receipt file not found.');
    }
}
