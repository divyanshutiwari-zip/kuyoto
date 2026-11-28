<?php

namespace App\Domain\Invoices;

use App\Models\Booking;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** GST invoices (always itemised — tax law), PDF via dompdf, sequential numbering per FY. */
class Invoices
{
    public function forBooking(Booking $b): Invoice
    {
        if ($existing = Invoice::where('invoiceable_type', $b->getMorphClass())->where('invoiceable_id', $b->id)->first()) {
            return $existing;
        }
        $f = $b->financials;
        $u = $b->user;
        $lines = [
            ['label' => __('ui.invoice.creator_service', ['title' => $b->title, 'creator' => $b->influencer->name]), 'amount' => $f->influencer_rate + $f->extras_amount, 'tax' => 0],
            ['label' => __('ui.invoice.platform_fee'), 'amount' => $f->brand_markup + $f->platform_fee, 'tax' => $f->gst_on_fees],
        ];
        if ($f->coupon_discount) {
            $lines[] = ['label' => __('ui.invoice.discount'), 'amount' => -$f->coupon_discount, 'tax' => 0];
        }

        return $this->create($b, $u, $lines, $u->business_name ?: $u->name, $u->gstin);
    }

    public function create(Model $for, Model $billed, array $lines, string $buyer, ?string $gstin): Invoice
    {
        return DB::transaction(function () use ($for, $billed, $lines, $buyer, $gstin) {
            $prefix = (string) setting('invoice.prefix', 'KY').'/'.\App\Domain\Payouts\Payouts::fy().'/';
            $seq = Invoice::where('number', 'like', $prefix.'%')->lockForUpdate()->count() + 1;
            $sub = array_sum(array_column($lines, 'amount'));
            $tax = array_sum(array_column($lines, 'tax'));
            $inv = Invoice::create(['number' => $prefix.str_pad((string) $seq, 5, '0', STR_PAD_LEFT), 'invoiceable_type' => $for->getMorphClass(), 'invoiceable_id' => $for->getKey(),
                'billed_type' => $billed->getMorphClass(), 'billed_id' => $billed->getKey(), 'seller_name' => (string) setting('invoice.seller_name', setting('site.legal_name', 'Kuyoto')),
                'seller_gstin' => setting('invoice.seller_gstin'), 'buyer_name' => $buyer, 'buyer_gstin' => $gstin, 'lines' => $lines, 'subtotal' => $sub, 'tax' => $tax, 'total' => $sub + $tax, 'issued_at' => now()]);
            dispatch(fn () => $this->renderPdf($inv))->afterResponse();

            return $inv;
        });
    }

    public function renderPdf(Invoice $inv): string
    {
        $path = 'invoices/'.str_replace('/', '-', $inv->number).'.pdf';
        Storage::disk(config('kuyoto.private_disk'))->put($path, Pdf::loadView('pdf.invoice', ['inv' => $inv, 'address' => setting('invoice.seller_address'), 'footer' => setting('invoice.footer_note')])->output());
        $inv->update(['pdf_path' => $path]);

        return $path;
    }
}
