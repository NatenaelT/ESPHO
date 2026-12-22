<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\NotificationDelivery;
use App\Models\NotificationTemplate;
use App\Models\PaymentAttempt;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserSession;
use App\Services\AccountDeletion;
use App\Services\AuditLogger;
use App\Support\HtmlSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SystemController extends Controller
{
    public const SETTINGS = [
        'home.hero_title' => ['label' => 'Homepage headline', 'type' => 'text'],
        'home.hero_text' => ['label' => 'Homepage introduction', 'type' => 'textarea'],
        'home.stats' => ['label' => 'Homepage key figures, one per line: value | label (for example 25% | current access rate)', 'type' => 'textarea'],
        'contact.email' => ['label' => 'Public contact email', 'type' => 'text'],
        'contact.phone' => ['label' => 'Public contact phone', 'type' => 'text'],
        'contact.address' => ['label' => 'Office address', 'type' => 'text'],
        'finance.bank_instructions' => ['label' => 'Bank transfer instructions shown on invoices (approved account details only)', 'type' => 'rich'],
        'finance.receipt_footer' => ['label' => 'Receipt footer (fiscal/receipt policy text)', 'type' => 'textarea'],
        'membership.certificate_signatory' => ['label' => 'Certificate signatory name and title', 'type' => 'text'],
        'privacy.retention_notice' => ['label' => 'Retention notice summary shown on the privacy page', 'type' => 'rich'],
        'social.facebook' => ['label' => 'Facebook page link', 'type' => 'text'],
        'social.telegram' => ['label' => 'Telegram channel link (https://t.me/...)', 'type' => 'text'],
        'social.linkedin' => ['label' => 'LinkedIn page link', 'type' => 'text'],
        'social.x' => ['label' => 'X (Twitter) link', 'type' => 'text'],
        'social.youtube' => ['label' => 'YouTube channel link', 'type' => 'text'],
        'social.instagram' => ['label' => 'Instagram link', 'type' => 'text'],
        'social.tiktok' => ['label' => 'TikTok link', 'type' => 'text'],
        'analytics.ga4_id' => ['label' => 'Google Analytics 4 measurement ID (optional, e.g. G-XXXXXXX). Built-in analytics work without it.', 'type' => 'text'],
    ];

    public function messages(Request $request)
    {
        return view('admin.messages', ['messages' => ContactMessage::with('user')
            ->when($request->query('kind'), fn ($w, $k) => $w->where('kind', $k))
            ->when($request->query('status', 'open') === 'open', fn ($w) => $w->whereIn('status', ['new', 'in_progress']), fn ($w) => $w->where('status', $request->query('status')))
            ->latest()->paginate(20)->withQueryString()]);
    }

    public function updateMessage(Request $request, ContactMessage $message)
    {
        $data = $request->validate(['status' => ['required', 'in:new,in_progress,closed']]);
        $message->update($data + ['handled_by' => $request->user()->id]);
        AuditLogger::record('message.status', $message, $data);

        return back()->with('success', 'Message updated.');
    }

    public function templates()
    {
        return view('admin.templates', [
            'templates' => NotificationTemplate::orderBy('key')->get(),
            'deliveries' => NotificationDelivery::latest()->take(25)->get(),
        ]);
    }

    public function updateTemplate(Request $request, NotificationTemplate $template)
    {
        $request->merge(['send_email' => $request->boolean('send_email'), 'send_in_app' => $request->boolean('send_in_app')]);
        $template->fill($request->validate(['subject' => ['required', 'string', 'max:190'], 'body' => ['required', 'string', 'max:5000'], 'send_email' => ['boolean'], 'send_in_app' => ['boolean']]));
        $diff = AuditLogger::diff($template);
        $template->save();
        AuditLogger::record('template.updated', $template, $diff);

        return back()->with('success', 'Template saved.');
    }

    public function settings()
    {
        return view('admin.settings', ['fields' => self::SETTINGS, 'values' => collect(self::SETTINGS)->mapWithKeys(fn ($v, $k) => [$k => Setting::get($k)])]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate(['settings' => ['array'], 'settings.*' => ['nullable', 'string', 'max:20000']]);
        foreach (self::SETTINGS as $key => $_) {
            $new = $data['settings'][str_replace('.', '_', $key)] ?? null;
            if (is_rich_html($new)) {
                $new = HtmlSanitizer::clean($new);
            }
            if ($new !== Setting::get($key)) {
                Setting::put($key, $new, $request->user()->id);
                AuditLogger::record('setting.updated', null, ['key' => $key]);
            }
        }

        return back()->with('success', 'Settings saved.');
    }

    public function users(Request $request)
    {
        $q = trim((string) $request->query('q'));

        return view('admin.users', [
            'users' => User::with('roles')
                ->when($q, fn ($w) => $w->where(fn ($s) => $s->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
                ->when($request->boolean('staff'), fn ($w) => $w->has('roles'))
                ->orderBy('name')->paginate(25)->withQueryString(),
            'roles' => Role::orderBy('name')->get(),
        ]);
    }

    public function updateRoles(Request $request, User $user)
    {
        $data = $request->validate(['roles' => ['array'], 'roles.*' => ['exists:roles,id'], 'account_state' => ['required', 'in:active,suspended,closed']]);
        $newRoles = Role::whereIn('id', $data['roles'] ?? [])->get();
        $superId = Role::where('slug', Role::SUPER_ADMIN)->value('id');
        $actor = $request->user();
        if (! $actor->isSuperAdmin() && ($newRoles->contains('id', $superId) !== $user->roles->contains('id', $superId))) {
            return back()->withErrors(['roles' => 'Only a super administrator can give or remove the super administrator role.']);
        }
        if (! $actor->isSuperAdmin() && $user->id === $actor->id) {
            // Nobody can give themselves access they don't already have.
            $added = $newRoles->whereNotIn('id', $user->roles->pluck('id'));
            $beyond = $added->flatMap(fn (Role $r) => $r->effectivePermissions())->diff($actor->permissions());
            if ($beyond->isNotEmpty()) {
                return back()->withErrors(['roles' => 'You cannot give yourself new permissions. Ask a super administrator.']);
            }
        }
        if ($user->id === $actor->id && ! $newRoles->contains(fn (Role $r) => $r->grants('roles.manage'))) {
            return back()->withErrors(['roles' => 'You cannot remove your own access to roles.']);
        }
        $before = $user->roles->pluck('slug')->all();
        $user->roles()->sync(collect($data['roles'] ?? [])->mapWithKeys(fn ($id) => [$id => ['assigned_by' => $request->user()->id, 'created_at' => now()]])->all());
        $user->update(['account_state' => $data['account_state']]);
        AuditLogger::record('user.roles_changed', $user, ['roles' => ['from' => $before, 'to' => $user->fresh()->roles->pluck('slug')->all()], 'account_state' => $data['account_state']]);

        return back()->with('success', 'Access updated for '.$user->name.'.');
    }

    public function showUser(User $user)
    {
        return view('admin.users-show', [
            'u' => $user->load('roles', 'profile', 'membership.category'),
            'roles' => Role::orderBy('name')->get(),
            'sessions' => UserSession::where('user_id', $user->id)->latest('logged_in_at')->take(15)->get(),
            'activity' => AuditLog::where('actor_id', $user->id)->latest('created_at')->take(20)->get(),
        ]);
    }

    public function destroyUser(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['delete' => 'You cannot delete your own account.']);
        }
        if ($user->isSuperAdmin() && ! $request->user()->isSuperAdmin()) {
            return back()->withErrors(['delete' => 'Only a super administrator can delete a super administrator.']);
        }
        $request->validate(['confirm' => ['required', 'in:DELETE']], ['confirm.in' => 'Type DELETE in capitals to confirm.']);
        $msg = AccountDeletion::delete($user, $request->user());

        return redirect()->route('admin.users.index')->with('success', $msg);
    }

    public function audit(Request $request)
    {
        return view('admin.audit', ['logs' => AuditLog::with('actor')
            ->when($request->query('action'), fn ($w, $a) => $w->where('action', 'like', $a.'%'))
            ->when($request->query('entity'), fn ($w, $e) => $w->where('entity_type', $e))
            ->latest('created_at')->paginate(50)->withQueryString()]);
    }

    /** Operational health without exposing member or financial records. */
    public function health()
    {
        $checks = [];
        try {
            DB::select('select 1');
            $checks['Database'] = ['ok' => true, 'detail' => 'Connected ('.DB::connection()->getDriverName().')'];
        } catch (\Throwable $e) {
            $checks['Database'] = ['ok' => false, 'detail' => 'Connection failed'];
        }
        $last = Cache::get('scheduler:last_run');
        $checks['Scheduler'] = ['ok' => $last && now()->diffInMinutes($last, true) < 5, 'detail' => $last ? 'Last run '.local_date($last, 'j M Y H:i') : 'Never run — configure cron'];
        $failed = DB::table('failed_jobs')->count();
        $checks['Failed jobs'] = ['ok' => $failed === 0, 'detail' => $failed.' failed'];
        $pending = DB::table('jobs')->count();
        $checks['Queue backlog'] = ['ok' => $pending < 100, 'detail' => $pending.' queued'];
        $exceptions = PaymentAttempt::whereIn('state', ['mismatch', 'expired'])->where('updated_at', '>=', now()->subDays(7))->count();
        $checks['Payment exceptions (7 days)'] = ['ok' => $exceptions === 0, 'detail' => (string) $exceptions];
        $checks['Debug mode'] = ['ok' => ! config('app.debug') || ! app()->isProduction(), 'detail' => config('app.debug') ? 'APP_DEBUG=true' : 'off'];
        $checks['Payment gateway'] = ['ok' => config('payments.driver') !== 'fake' || ! app()->isProduction(), 'detail' => config('payments.driver').' / '.config('payments.chapa.mode')];
        $backup = Cache::get('backup:last_success');
        $checks['Backups'] = ['ok' => $backup && now()->diffInHours($backup, true) < 26, 'detail' => $backup ? 'Last success '.local_date($backup, 'j M Y H:i') : 'No backup recorded (see docs/OPERATIONS.md)'];
        $free = @disk_free_space(storage_path());
        $checks['Storage free'] = ['ok' => $free === false || $free > 500 * 1024 * 1024, 'detail' => $free ? round($free / 1024 / 1024 / 1024, 1).' GB' : 'unknown'];

        $opt = Cache::get('site:optimize:last');
        $checks['Daily optimisation'] = ['ok' => $opt && now()->diffInHours($opt['ran_at'], true) < 26, 'detail' => $opt ? 'Last run '.local_date($opt['ran_at'], 'j M Y H:i').' ('.$opt['seconds'].' s)' : 'Not run yet (runs every night at 03:30)'];

        return view('admin.health', ['checks' => $checks, 'optimize' => $opt]);
    }

    /** Run the daily clean-up now. */
    public function optimize(Request $request)
    {
        @set_time_limit(120);
        Artisan::call('site:optimize');
        AuditLogger::record('system.optimize');

        return back()->with('status', 'Optimisation finished. See the report below.');
    }
}
