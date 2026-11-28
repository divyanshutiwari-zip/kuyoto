<?php

namespace App\Http\Controllers;

use App\Domain\Media\MediaService;
use App\Models\Message;
use Illuminate\Http\Request;

/** Chat files live on the private disk; only the two participants can open them. */
class ChatAttachmentController extends Controller
{
    public function show(Request $r, Message $message, MediaService $media)
    {
        $c = $message->conversation;
        $this->own($c && $message->attachment_path && (($r->user('web') && $r->user('web')->id === $c->user_id) || ($r->user('influencer') && $r->user('influencer')->id === $c->influencer_id)));
        $path = $media->absolutePath($message->attachment_path, true) ?? abort(404);

        return response()->download($path, $message->attachment_name ?: basename($path), ['Cache-Control' => 'private, no-store']);
    }
}
