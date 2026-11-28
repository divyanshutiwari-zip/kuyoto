<?php

namespace App\Http\Controllers\Web;

use App\Domain\Security\Turnstile;
use App\Http\Controllers\Controller;
use App\Models\Form;
use App\Models\FormSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/** Submissions for CMS-built forms + newsletter. Honeypot + rate-limit + optional Turnstile. */
class FormController extends Controller
{
    public function submit(Request $r, string $slug)
    {
        $form = Form::where('slug', $slug)->where('is_active', true)->firstOrFail();
        abort_if(filled($r->input('_hp')), 422);
        app(Turnstile::class)->verify($r);
        $rules = [];
        foreach ((array) $form->fields as $f) {
            $base = ($f['required'] ?? false) ? 'required' : 'nullable';
            $rules['data.'.$f['name']] = match ($f['type'] ?? 'text') {
                'email' => "$base|email|max:190", 'tel' => "$base|string|max:20", 'number' => "$base|numeric", 'checkbox' => ($f['required'] ?? false) ? 'accepted' : 'nullable|boolean',
                'select' => "$base|string|in:".implode(',', array_map(fn ($o) => str_replace(',', '', $o), $f['options'] ?? [])), 'textarea' => "$base|string|max:5000", default => "$base|string|max:500",
            };
        }
        $data = $r->validate($rules)['data'] ?? [];
        $data = array_map(fn ($v) => is_string($v) ? strip_tags($v) : $v, $data);
        FormSubmission::create(['form_id' => $form->id, 'data' => $data, 'ip' => $r->ip()]);
        if ($form->notify_email) {
            rescue(fn () => Mail::raw(collect($data)->map(fn ($v, $k) => "$k: ".(is_bool($v) ? ($v ? 'yes' : 'no') : $v))->implode("\n"), fn ($m) => $m->to($form->notify_email)->subject('New submission: '.$form->name)), null, true);
        }

        return back()->with('success', $form->t('success_message') ?: __('ui.forms.thanks'));
    }

    public function newsletter(Request $r)
    {
        $d = $r->validate(['email' => 'required|email|max:190', '_hp' => 'nullable|max:0']);
        $form = Form::firstOrCreate(['slug' => 'newsletter'], ['name' => 'Newsletter', 'fields' => [['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true, 'options' => []]], 'is_active' => true]);
        if (! FormSubmission::where('form_id', $form->id)->where('data->email', strtolower($d['email']))->exists()) {
            FormSubmission::create(['form_id' => $form->id, 'data' => ['email' => strtolower($d['email'])], 'ip' => $r->ip()]);
        }

        return back()->with('success', __('ui.forms.subscribed'));
    }
}
