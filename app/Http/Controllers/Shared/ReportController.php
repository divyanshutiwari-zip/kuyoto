<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Influencer;
use App\Models\Message;
use App\Models\Report;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    use ResolvesActor;

    public function store(Request $r)
    {
        $me = $this->actor($r);
        $d = $r->validate(['type' => 'required|in:creator,brand,review,message,campaign', 'id' => 'required|string|max:40', 'reason' => 'required|in:fake,spam,offensive,contact_bypass,fraud,other', 'details' => 'nullable|string|max:2000']);
        $target = match ($d['type']) {
            'creator' => Influencer::where('public_id', $d['id'])->orWhere('username', $d['id'])->first(),
            'brand' => User::where('public_id', $d['id'])->first(),
            'review' => Review::find((int) $d['id']),
            'message' => Message::find((int) $d['id']),
            'campaign' => Campaign::where('public_id', $d['id'])->first(),
        } ?? abort(404);
        if ($target instanceof Message) {
            $this->own($target->conversation?->involves($me) ?? false);
        }
        Report::firstOrCreate(['reporter_type' => $me->getMorphClass(), 'reporter_id' => $me->id, 'reportable_type' => $target->getMorphClass(), 'reportable_id' => $target->getKey(), 'status' => 'open'],
            ['reason' => $d['reason'], 'details' => isset($d['details']) ? strip_tags($d['details']) : null]);

        return $this->ok(__('ui.report.thanks'));
    }
}
