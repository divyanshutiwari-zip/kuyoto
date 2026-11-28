<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Audit;
use App\Domain\Media\MediaService;
use App\Domain\Notify\Notifier;
use App\Domain\Trust\TrustScore;
use App\Http\Controllers\Controller;
use App\Models\Influencer;
use App\Models\Verification;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** KYC / social proof / bank / GST review queue. Documents stream from private disk, never public URLs. */
class VerificationController extends Controller
{
    public function index(Request $r)
    {
        $status = in_array($r->query('status'), ['pending', 'approved', 'rejected'], true) ? $r->query('status') : 'pending';
        $items = Verification::with('verifiable')->where('status', $status)->when($r->query('type'), fn ($q, $t) => $q->where('type', $t))->oldest()->paginate(30)->withQueryString();

        return Inertia::render('Admin/Verifications', [
            'items' => $items->through(fn (Verification $v) => ['id' => $v->id, 'type' => $v->type, 'status' => $v->status, 'note' => $v->note, 'at' => $v->created_at?->diffForHumans(),
                'who' => $v->verifiable ? ['kind' => $v->verifiable_type, 'name' => $v->verifiable->name, 'id' => $v->verifiable->public_id,
                    'url' => $v->verifiable_type === 'influencer' ? route('admin.creators.show', $v->verifiable->public_id) : route('admin.brands.show', $v->verifiable->public_id)] : null,
                'data' => collect((array) $v->data)->except(['pan', 'account_number', 'aadhaar'])->merge(isset($v->data['pan']) ? ['pan' => '••••••'.substr((string) $v->data['pan'], -4)] : [])->all(),
                'has_document' => (bool) $v->document_path]),
            'status' => $status, 'type' => $r->query('type'),
            'counts' => Verification::where('status', 'pending')->selectRaw('type, COUNT(*) c')->groupBy('type')->pluck('c', 'type'),
        ]);
    }

    public function document(Verification $verification, MediaService $media)
    {
        abort_unless($verification->document_path, 404);
        app(Audit::class)->log('verification.document.viewed', $verification);
        $path = $media->absolutePath($verification->document_path, true) ?? abort(404);

        return response()->file($path, ['Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex']);
    }

    public function decide(Request $r, Verification $verification)
    {
        $d = $r->validate(['decision' => 'required|in:approved,rejected', 'note' => 'nullable|required_if:decision,rejected|string|max:255']);
        app(\App\Domain\Verification\Approver::class)->decide($verification, $d['decision'], $d['note'] ?? null, $r->user('admin')->id);

        return $this->ok('Decision saved.');
    }
}
