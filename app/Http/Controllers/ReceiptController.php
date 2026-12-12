<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Receipt;
use App\Services\AccessService;
use App\Support\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Response;

class ReceiptController extends Controller
{
    public function download(string $receiptId)
    {
        $membership = app(TenantContext::class)->membership();
        abort_unless($membership && app(AccessService::class)->can($membership, 'payment.read'), 403);

        $receipt = Receipt::with(['payment.booking.instalments'])->findOrFail($receiptId);
        $snapshot = $receipt->snapshot;

        $labels = $receipt->payment->booking->instalments->pluck('label', 'id')->all();
        $tenant = app(TenantContext::class)->tenant();

        $pdf = Pdf::loadView('pdf.receipt', [
            'snapshot' => $snapshot,
            'tenant' => $tenant,
            'instalmentLabels' => $labels,
        ])->setPaper('a4');

        $hash = hash('sha256', $receipt->id.$receipt->receipt_number);

        return Response::make($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$receipt->receipt_number.'.pdf"',
            'X-Document-Hash' => $hash,
        ]);
    }
}
