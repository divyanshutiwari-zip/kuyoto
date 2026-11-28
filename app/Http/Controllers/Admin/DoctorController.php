<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Maintenance\SiteDoctor;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Throwable;

/** Superadmin → Site Doctor: health report, one-click fixes, error log, versions & updates, AI diagnosis. */
class DoctorController extends Controller
{
    public function __construct(private readonly SiteDoctor $doctor) {}

    public function index(Request $r)
    {
        $a = $r->user('admin');

        return Inertia::render('Admin/Doctor', [
            'report' => Cache::get('doctor.last') ?? $this->doctor->scan(),
            'errors' => $this->doctor->errors(72),
            'versions' => $this->doctor->versions(),
            'release' => ($rel = Cache::get('doctor.latest_release')) ? $rel + ['newer' => version_compare($rel['version'], (string) config('kuyoto.version'), '>')] : null,
            'actions' => SiteDoctor::ACTIONS, 'safe' => SiteDoctor::SAFE,
            'auto' => ['fix' => (bool) setting('maintenance.auto_fix', true), 'update' => (bool) setting('maintenance.auto_update', false), 'alerts' => (bool) setting('maintenance.email_alerts', true), 'manifest' => (bool) setting('system.update_manifest_url')],
            'can' => ['run' => $a->allows('maintenance.run'), 'update' => $a->allows('maintenance.update'), 'install' => (bool) $a->is_super],
            'advice' => session('doctor_advice'),
        ]);
    }

    public function scan()
    {
        $rep = $this->doctor->scan();

        return back()->with('success', "Scan done — health {$rep['score']}%.");
    }

    public function fix(Request $r)
    {
        $d = $r->validate(['action' => 'required|string|in:'.implode(',', array_keys(SiteDoctor::ACTIONS))]);
        try {
            $msg = $this->doctor->fix($d['action']);
        } catch (Throwable $e) {
            return back()->with('error', 'Fix failed: '.mb_substr($e->getMessage(), 0, 240));
        }
        $this->doctor->scan();

        return back()->with('success', $msg);
    }

    public function autoFix()
    {
        $done = $this->doctor->autoFix();
        $this->doctor->scan();

        return back()->with($done ? 'success' : 'info', $done ? 'Fixed: '.implode(', ', array_map(fn ($a) => SiteDoctor::ACTIONS[$a], $done)) : 'Nothing safe to auto-fix. Remaining items need a decision from you.');
    }

    public function advise()
    {
        return back()->with('doctor_advice', $this->doctor->advise());
    }

    public function packages()
    {
        try {
            $n = count($this->doctor->checkPackages());
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Checked $n packages for newer versions.");
    }

    public function checkUpdate()
    {
        if (! setting('system.update_manifest_url')) {
            return back()->with('info', 'Add your update server link first: Settings → Site Doctor & updates.');
        }
        $rel = $this->doctor->latest(true);
        if (! $rel) {
            return back()->with('error', 'Update server did not answer with a valid latest.json.');
        }

        return back()->with('success', version_compare($rel['version'], (string) config('kuyoto.version'), '>') ? "v{$rel['version']} is available." : 'You are on the latest version.');
    }

    public function install(Request $r)
    {
        $a = $r->user('admin');
        abort_unless($a?->is_super, 403, 'Only a superadmin can install updates.');
        $r->validate(['password' => 'required|string']);
        if (! Hash::check((string) $r->input('password'), $a->password)) {
            throw ValidationException::withMessages(['password' => 'Wrong password.']);
        }
        try {
            $log = $this->doctor->installLatest();
        } catch (Throwable $e) {
            return back()->with('error', 'Update failed: '.$e->getMessage().' — nothing was changed, or use Rollback on the System page.');
        }
        app(\App\Domain\Audit\Audit::class)->log('admin.system.update', null, null, ['via' => 'doctor']);

        return back()->with('success', implode(' · ', array_slice($log, 0, 3)));
    }
}
