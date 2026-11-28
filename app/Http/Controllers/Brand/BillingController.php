<?php

namespace App\Http\Controllers\Brand;

use App\Domain\Invoices\Invoices;
use App\Domain\Ledger\Wallets;
use App\Domain\Payments\PaymentService;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class BillingController extends Controller
{
    public function wallet(Request $r, Wallets $wallets)
    {
        $u = $r->user('web');
        $w = $wallets->for($u);

        return Inertia::render('App/Brand/Wallet', ['balance' => $w->balance, 'pending' => $w->pending,
            'transactions' => $w->transactions()->latest()->paginate(25)->through(fn ($t) => ['type' => $t->type, 'amount' => $t->amount, 'reason' => $t->reason, 'balance' => $t->balance_after, 'at' => $t->created_at?->toDayDateTimeString()]),
            'payments' => Payment::where('payer_type', 'user')->where('payer_id', $u->id)->latest()->limit(20)->get()->map(fn ($p) => ['id' => $p->public_id, 'for' => $p->payable_type, 'amount' => $p->amount, 'status' => $p->status, 'method' => $p->method, 'at' => $p->created_at?->toDateString()]),
            'topup' => ['enabled' => feature('wallet'), 'min' => (int) setting('payments.topup_min', 50000), 'presets' => (array) setting('payments.topup_presets', [100000, 250000, 500000])]]);
    }

    public function topup(Request $r, Wallets $wallets, PaymentService $payments)
    {
        abort_unless(feature('wallet'), 404);
        $u = $r->user('web');
        $amount = (int) round(((float) $r->validate(['amount' => 'required|numeric|min:1|max:500000'])['amount']) * 100);
        abort_if($amount < (int) setting('payments.topup_min', 50000), 422, __('ui.wallet.min', ['amount' => rupees((int) setting('payments.topup_min', 50000))]));
        $res = $payments->start($wallets->for($u), $u, $amount);

        return response()->json($res + ['fake_url' => ($res['checkout']['driver'] ?? '') === 'fake' ? route('payments.fake', $res['payment']) : null]);
    }

    public function invoices(Request $r)
    {
        $u = $r->user('web');

        return Inertia::render('App/Brand/Invoices', ['items' => Invoice::where('billed_type', 'user')->where('billed_id', $u->id)->latest('issued_at')->paginate(25)
            ->through(fn ($i) => ['id' => $i->id, 'number' => $i->number, 'total' => $i->total, 'tax' => $i->tax, 'at' => $i->issued_at?->toDateString(), 'for' => $i->invoiceable_type]),
            'gstin' => $u->gstin]);
    }

    public function pdf(Request $r, Invoice $invoice, Invoices $invoices)
    {
        $this->own($invoice->billed_type === 'user' && $invoice->billed_id === $r->user('web')->id);
        $path = $invoice->pdf_path && Storage::disk(config('kuyoto.private_disk'))->exists($invoice->pdf_path) ? $invoice->pdf_path : $invoices->renderPdf($invoice);

        return Storage::disk(config('kuyoto.private_disk'))->download($path, $invoice->number.'.pdf');
    }
}
