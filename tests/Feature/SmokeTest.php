<?php

namespace Tests\Feature;

use App\Admin\Registry;
use App\Models\Admin;
use App\Models\Influencer;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Tests\TestCase;
use Throwable;

/**
 * Opens EVERY GET page as the right person (guest / brand / creator / superadmin) and lists
 * every page that crashes (HTTP 500) with the exact error + file:line. It does not stop at the
 * first crash — you get the full list in one run.
 *
 *   php artisan test --filter=SmokeTest
 *
 * Report is also written to storage/logs/smoke-report.txt
 */
class SmokeTest extends TestCase
{
    use RefreshDatabase;

    private const SKIP_NAMES = ['logout', 'google.redirect', 'google.callback', 'payments.fake', 'payments.return', 'password.reset', 'admin.logout'];

    private const SKIP_URI = ['#^_ignition#', '#^sanctum#', '#^horizon#', '#/horizon#', '#^up$#', '#^broadcasting#', '#^storage/#'];

    private array $fail = [];

    private array $skipped = [];

    private array $redirects = [];

    private int $ok = 0;

    public function test_every_page_opens_without_crashing(): void
    {

        $brand = User::where('email', 'chai@demo.kuyoto.test')->firstOrFail();
        $creator = Influencer::where('username', 'aarav.eats')->firstOrFail();
        $admin = Admin::forceCreate(['name' => 'Smoke', 'email' => 'smoke@test.local', 'password' => 'Smoke-Test-123!', 'is_super' => true,
            'status' => 'active', 'two_factor_confirmed_at' => now()]);

        foreach (Router::getRoutes() as $route) {
            /** @var Route $route */
            if (! in_array('GET', $route->methods(), true) || $this->skip($route)) {
                continue;
            }
            foreach ($this->urls($route) as $url) {
                if ($url === null) {
                    continue;
                }
                $this->hit($route, $url, $brand, $creator, $admin);
            }
        }

        $report = $this->report();
        @file_put_contents(storage_path('logs/smoke-report.txt'), $report);
        fwrite(STDERR, "\n".$report."\n");

        $this->assertSame([], $this->fail, count($this->fail).' page(s) crashed — see list above / storage/logs/smoke-report.txt');
    }

    private function skip(Route $r): bool
    {
        if (in_array((string) $r->getName(), self::SKIP_NAMES, true)) {
            return true;
        }
        foreach (self::SKIP_URI as $re) {
            if (preg_match($re, $r->uri())) {
                return true;
            }
        }

        return false;
    }

    /** Fill route parameters. Returns one or more concrete URLs (null entries = could not fill). */
    private function urls(Route $r): array
    {
        $uri = $r->uri();
        $params = $r->parameterNames();
        if ($params === []) {
            return ['/'.ltrim($uri, '/')];
        }

        // Admin generic resources: hit index/create/export for every registered resource, and edit for its first row.
        if (in_array('resource', $params, true) && str_contains($uri, '/r/{resource}')) {
            $out = [];
            foreach (Registry::RESOURCES as $c) {
                $slug = $c::slug();
                if (str_ends_with($uri, '{id}')) {
                    $first = Registry::find($slug)?->newQuery()->first();
                    $out[] = $first ? $this->fill($uri, ['resource' => $slug, 'id' => $first->getKey()]) : $this->noData($r, "resource $slug has no rows");
                } else {
                    $out[] = $this->fill($uri, ['resource' => $slug]);
                }
            }

            return $out;
        }

        $values = [];
        $models = [];
        foreach ($r->signatureParameters(['subClass' => Model::class]) as $p) {
            $models[$p->getName()] = $p->getType()?->getName();
        }
        foreach ($params as $name) {
            $v = $this->value($name, $uri, $models[$name] ?? null);
            if ($v === null) {
                if ($r->getOptionalParameterNames() && array_key_exists($name, $r->getOptionalParameterNames())) {
                    $v = '';
                } else {
                    return [$this->noData($r, "no value for {{$name}}")];
                }
            }
            $values[$name] = $v;
        }

        return [$this->fill($uri, $values)];
    }

    private function value(string $name, string $uri, ?string $modelClass): string|int|null
    {
        if ($modelClass && class_exists($modelClass)) {
            try {
                $m = $modelClass::query()->first();

                return $m?->getRouteKey();
            } catch (Throwable) {
                return null;
            }
        }

        return match (true) {
            $name === 'username' => 'aarav.eats',
            $name === 'city' => 'varanasi',
            $name === 'category' => 'food',
            $name === 'locale' => 'hi',
            $name === 'role' => 'creator',
            $name === 'type' => 'creators',
            $name === 'deliverable' => 'reel',
            $name === 'resource' => 'content',               // creator tool lists
            $name === 'slug' && str_starts_with($uri, 'help/') => \App\Models\HelpArticle::value('slug'),
            $name === 'slug' && str_starts_with($uri, 'blog/') => null, // blog has no seeded posts
            $name === 'slug' && str_starts_with($uri, 'kit/') => \App\Models\MediaKit::value('slug'),
            $name === 'slug' => 'about',                       // CMS catch-all page
            default => null,
        };
    }

    private function fill(string $uri, array $values): string
    {
        foreach ($values as $k => $v) {
            $uri = str_replace(['{'.$k.'?}', '{'.$k.'}'], (string) $v, $uri);
        }

        return '/'.trim(preg_replace('#/+#', '/', $uri), '/');
    }

    private function noData(Route $r, string $why): ?string
    {
        $this->skipped[] = str_pad($r->uri(), 50).' '.$why;

        return null;
    }

    private function hit(Route $r, string $url, User $brand, Influencer $creator, Admin $admin): void
    {
        $mw = implode(',', $r->gatherMiddleware());
        $as = match (true) {
            str_contains($mw, 'admin.area') && ! str_contains((string) $r->getName(), 'login') && ! str_contains((string) $r->getName(), '2fa') => 'admin',
            str_contains($mw, 'auth:influencer') => 'creator',
            str_contains($mw, 'auth:web') || preg_match('/(^|,)auth(,|$)/', $mw) => 'brand',
            default => 'guest',
        };

        $this->app['auth']->forgetGuards();
        $req = $this;
        if ($as === 'admin') {
            $req = $this->actingAs($admin, 'admin')->withSession(['admin_2fa' => true, 'admin_seen' => now()->timestamp]);
        } elseif ($as === 'creator') {
            $req = $this->actingAs($creator, 'influencer');
        } elseif ($as === 'brand') {
            $req = $this->actingAs($brand, 'web');
        }

        try {
            $res = $req->get($url);
            $status = $res->getStatusCode();
            if ($status >= 500) {
                $e = $res->exception;
                $where = $e ? basename($e->getFile()).':'.$e->getLine() : '';
                $first = $e ? $this->firstAppFrame($e) : '';
                $this->fail[] = sprintf("%-6s %-55s %s\n         %s %s%s", $as, $url, $status, $e ? get_class($e).': '.$e->getMessage() : 'no exception captured', $where, $first ? "\n         app: $first" : '');
            } elseif ($status >= 300 && $status < 400 && $as !== 'guest') {
                $this->redirects[] = sprintf('%-7s %-50s %s → %s', $as, $url, $status, $res->headers->get('Location'));
            } elseif ($status >= 400 && $as !== 'guest') {
                $this->redirects[] = sprintf('%-7s %-50s %s', $as, $url, $status);
            } else {
                $this->ok++;
            }
        } catch (Throwable $e) {
            $this->fail[] = sprintf("%-6s %-55s EXC\n         %s: %s %s:%d", $as, $url, get_class($e), $e->getMessage(), basename($e->getFile()), $e->getLine());
        }
    }

    /** First stack frame inside app/ — the line in OUR code that led to the crash. */
    private function firstAppFrame(Throwable $e): string
    {
        foreach (array_merge([['file' => $e->getFile(), 'line' => $e->getLine()]], $e->getTrace()) as $f) {
            $file = str_replace('\\', '/', $f['file'] ?? '');
            if (str_contains($file, '/app/') || str_contains($file, '/routes/') || str_contains($file, '/resources/views/')) {
                return substr($file, strpos($file, '/app/') !== false ? strpos($file, '/app/') + 1 : (strpos($file, '/routes/') !== false ? strpos($file, '/routes/') + 1 : strpos($file, '/resources/') + 1)).':'.($f['line'] ?? '?');
            }
        }

        return '';
    }

    private function report(): string
    {
        $out = "==================== KUYOTO SMOKE TEST ====================\n";
        $out .= 'OK: '.$this->ok.'   CRASHED: '.count($this->fail).'   SKIPPED (no test data): '.count($this->skipped)."\n\n";
        if ($this->fail) {
            $out .= "---- CRASHED PAGES ----\n".implode("\n\n", $this->fail)."\n\n";
        }
        if ($this->redirects) {
            $out .= "---- LOGGED-IN PAGES THAT DID NOT OPEN (redirect / 4xx) — check each ----\n".implode("\n", $this->redirects)."\n\n";
        }
        if ($this->skipped) {
            $out .= "---- SKIPPED (need data, e.g. a booking) ----\n".implode("\n", $this->skipped)."\n";
        }

        return $out;
    }
}
