<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\LessonProgress;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Short lessons for creators and brands. Content is managed in Superadmin → Lessons. */
class LearnController extends Controller
{
    use ResolvesActor;

    public function index(Request $r)
    {
        $me = $this->actor($r);
        $aud = $this->area($r);
        $done = LessonProgress::where('learner_type', $me->getMorphClass())->where('learner_id', $me->id)->whereNotNull('completed_at')->pluck('lesson_id')->all();
        $items = Lesson::where('is_published', true)->whereIn('audience', [$aud, 'all'])->orderBy('sort')->get()
            ->map(fn (Lesson $l) => ['id' => $l->id, 'slug' => $l->slug, 'title' => $l->t('title'), 'summary' => $l->t('summary'), 'minutes' => $l->minutes, 'video' => $l->video_url, 'done' => in_array($l->id, $done, true)]);
        $open = $r->query('lesson') ? Lesson::where('is_published', true)->whereIn('audience', [$aud, 'all'])->where('slug', $r->query('lesson'))->first() : null;

        return Inertia::render('App/Learn', ['area' => $aud, 'lessons' => $items, 'progress' => ['done' => count(array_intersect($done, $items->pluck('id')->all())), 'total' => $items->count()],
            'lesson' => $open ? ['id' => $open->id, 'slug' => $open->slug, 'title' => $open->t('title'), 'body' => \App\Domain\Cms\HtmlSanitizer::clean($open->t('body')), 'video' => $open->video_url, 'done' => in_array($open->id, $done, true)] : null]);
    }

    public function complete(Request $r, Lesson $lesson)
    {
        $me = $this->actor($r);
        LessonProgress::updateOrCreate(['lesson_id' => $lesson->id, 'learner_type' => $me->getMorphClass(), 'learner_id' => $me->id], ['completed_at' => now()]);

        return $this->ok(__('ui.learn.done'));
    }
}
