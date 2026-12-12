<?php

declare(strict_types=1);

namespace Tests\Feature\Payments;

use App\Domain\Bookings\BookingService;
use App\Domain\Payments\LedgerService;
use App\Models\Booking;
use App\Models\Membership;
use App\Models\Payment;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class LedgerServiceTest extends TestCase
{
    private LedgerService $ledger;
    private Membership $admin;
    private Membership $head;
    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedDemo(1);
        $this->seedDemo(2);
        $this->seedDemo(3);
        $this->seedDemo(4);
        $this->admin = $this->withTenantContext('admin.demo@example.test');
        $this->head = Membership::whereHas('user', fn ($q) => $q->where('email', 'head1.demo@example.test'))->firstOrFail();
        $this->ledger = app(LedgerService::class);
        $this->booking = Booking::where('status', 'booked')->whereHas('instalments')->firstOrFail();
    }

    private function postPymt(int $paise, array $extra = []): Payment
    {
        return $this->ledger->postPayment($this->booking, array_merge([
            'amount_paise' => $paise,
            'method' => 'bank_transfer',
            'payment_date' => now()->toDateString(),
            'reference' => 'UTR'.mt_rand(100000, 999999),
        ], $extra), $this->admin->id);
    }

    public function test_post_payment_allocates_oldest_first_and_issues_receipt(): void
    {
        $first = $this->booking->instalments->first();
        $payment = $this->postPymt((int) $first->amount_paise + 100000);

        $payment->refresh();
        $this->assertNotNull($payment->receipt);
        $this->assertMatchesRegularExpression('/^RC-\d{5}$/', $payment->receipt->receipt_number);

        $allocs = $payment->allocations;
        // first instalment fully covered, remainder flows to next or credit
        $firstAlloc = $allocs->firstWhere('instalment_id', $first->id);
        $this->assertSame((int) $first->amount_paise, (int) $firstAlloc->amount_paise);
        $this->assertSame((int) $payment->amount_paise, (int) $allocs->sum('amount_paise'));
        $this->assertSame($payment->receipt->snapshot['customer_name'], $this->booking->customer->contact->name);
    }

    public function test_allocations_must_sum_exactly(): void
    {
        $inst = $this->booking->instalments->first();
        $this->expectException(HttpException::class);
        $this->postPymt(100000, ['allocations' => [['instalment_id' => $inst->id, 'amount_paise' => 50000]]]);
    }

    public function test_reversal_creates_negative_compensating_entry(): void
    {
        $payment = $this->postPymt(200000);
        $before = $this->ledger->position($this->booking->fresh());

        $this->ledger->requestReversal($payment, 'Bank chargeback', $this->admin->id);

        // self-approval banned
        try {
            $this->ledger->approveReversal($payment->fresh(), $this->admin->id);
            $this->fail('expected 422');
        } catch (HttpException $e) {
        }

        $reversal = $this->ledger->approveReversal($payment->fresh(), $this->head->id);
        $this->assertSame(-200000, (int) $reversal->amount_paise);
        $this->assertSame('reversed', $payment->fresh()->status);

        $after = $this->ledger->position($this->booking->fresh());
        $this->assertSame($before['net_received_paise'] - 200000, $after['net_received_paise']);

        // original payment and receipt preserved
        $this->assertNotNull(Payment::find($payment->id));
        $this->assertNotNull($payment->receipt);
    }

    public function test_partial_payments_across_multiple_instalments(): void
    {
        $insts = $this->booking->instalments;
        $first = $insts[0];
        $second = $insts[1];

        // pay half of first instalment
        $half = intdiv((int) $first->amount_paise, 2);
        $p1 = $this->postPymt($half, ['allocations' => [['instalment_id' => $first->id, 'amount_paise' => $half]]]);

        $pos = $this->ledger->position($this->booking->fresh());
        $firstRow = collect($pos['instalments'])->firstWhere('id', $first->id);
        $this->assertSame((int) $first->amount_paise - $half, $firstRow['outstanding_paise']);

        // pay rest of first + explicit chunk of second
        $rest = (int) $first->amount_paise - $half;
        $chunk = 75000;
        $this->postPymt($rest + $chunk, ['allocations' => [
            ['instalment_id' => $first->id, 'amount_paise' => $rest],
            ['instalment_id' => $second->id, 'amount_paise' => $chunk],
        ]]);

        $pos = $this->ledger->position($this->booking->fresh());
        $rows = collect($pos['instalments']);
        $this->assertSame(0, $rows->firstWhere('id', $first->id)['outstanding_paise']);
        $this->assertSame((int) $second->amount_paise - $chunk, $rows->firstWhere('id' , $second->id)['outstanding_paise']);
    }

    public function test_overpayment_becomes_unallocated_credit(): void
    {
        $total = (int) $this->booking->agreed_amount_paise;
        $this->postPymt($total + 500000);
        $pos = $this->ledger->position($this->booking->fresh());
        $this->assertSame(500000, $pos['unallocated_credit_paise']);
        $this->assertSame(-500000, $pos['contract_balance_paise'], 'overpaid shows negative balance (credit)');
    }

    public function test_due_and_overdue_boundary_logic(): void
    {
        // force first instalment due yesterday
        $inst = $this->booking->instalments->first();
        \Illuminate\Support\Facades\DB::table('instalments')->where('id', $inst->id)->update(['due_date' => now()->subDay()->toDateString()]);

        $pos = $this->ledger->position($this->booking->fresh());
        $row = collect($pos['instalments'])->firstWhere('id', $inst->id);
        $this->assertTrue($row['is_overdue']);
        $this->assertSame((int) $inst->amount_paise, $pos['due_outstanding_paise'] >= (int) $inst->amount_paise ? $pos['due_outstanding_paise'] : 0);

        // future instalments are not due
        $future = $this->booking->instalments->firstWhere('due_rule', 'days_after_booking');
        if ($future) {
            \Illuminate\Support\Facades\DB::table('instalments')->where('id', $future->id)->update(['due_date' => now()->addMonth()->toDateString()]);
            $pos = $this->ledger->position($this->booking->fresh());
            $frow = collect($pos['instalments'])->firstWhere('id', $future->id);
            $this->assertFalse($frow['is_overdue']);
        }
    }

    public function test_idempotent_posting_replay(): void
    {
        $data = [
            'amount_paise' => 100000,
            'method' => 'bank_transfer',
            'payment_date' => now()->toDateString(),
            'idempotency_key' => 'pay-test-1',
        ];
        $p1 = $this->ledger->postPayment($this->booking, $data, $this->admin->id);
        $p2 = $this->ledger->postPayment($this->booking, $data, $this->admin->id);
        $this->assertSame($p1->id, $p2->id);
        $this->assertSame(1, Payment::where('idempotency_key', 'pay-test-1')->count());
    }

    public function test_payment_rejected_on_cancelled_or_draft_booking(): void
    {
        $draft = Booking::where('status', 'draft')->first() ?? Booking::where('status', 'rejected')->firstOrFail();
        $this->expectException(HttpException::class);
        $this->ledger->postPayment($draft, [
            'amount_paise' => 1000, 'method' => 'cash', 'payment_date' => now()->toDateString(),
        ], $this->admin->id);
    }
}
