<?php

namespace App\View;

use App\Enums\CompanyStatus;
use App\Models\Alert;
use App\Models\Subscription;
use App\Support\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Data for the notification bell (top bar) and the subscription notice.
 *  - Company users: their company's unread alerts (the list itself is loaded by JavaScript).
 *  - Super Admin: subscriptions that end within 14 days.
 * Calculated once per page.
 */
class TopbarComposer
{
    /** @var array{key: string, data: array}|null */
    private ?array $cache = null;

    public function compose(View $view): void
    {
        // Cached for ONE request and ONE user only (topbar + banner share the numbers)
        $key = spl_object_id(request()).':'.(auth()->id() ?? 0);
        if (($this->cache['key'] ?? null) !== $key) {
            $this->cache = ['key' => $key, 'data' => $this->build()];
        }
        $view->with($this->cache['data']);
    }

    private function build(): array
    {
        $user = auth()->user();
        $out = ['bell' => null, 'subscriptionNotice' => null];
        if (! $user) {
            return $out;
        }

        if ($user->isSuperAdmin()) {
            $soon = Subscription::with(['plan:id,name', 'company:id,uid,name'])
                ->where('status', 'active')
                ->where('ends_on', '<=', now()->addDays(14)->toDateString())
                ->orderBy('ends_on')
                ->limit(8)
                ->get();

            $out['bell'] = [
                'mode' => 'admin',
                'unread' => $soon->count(),
                'items' => $soon->map(fn (Subscription $s) => [
                    'title' => ($s->company?->name ?? '?').' – '.($s->plan?->name ?? ''),
                    'text' => 'Ends '.$s->ends_on->format('d M Y').' ('.$this->daysText($s->daysLeft()).')',
                    'url' => $s->company ? route('admin.subscriptions.company', $s->company->uid) : route('admin.subscriptions'),
                    'urgent' => $s->daysLeft() <= 7,
                ])->all(),
                'allUrl' => route('admin.subscriptions', ['filter' => 'expiring']),
            ];

            return $out;
        }

        if (! app(TenantContext::class)->hasCompany()) {
            return $out;
        }

        $out['bell'] = [
            'mode' => 'company',
            'unread' => Alert::unread()->count(),
            'feedUrl' => route('client.alerts.feed'),
            'readAllUrl' => route('client.alerts.read-all'),
            'allUrl' => route('client.alerts.index'),
            'refresh' => (int) config('trackpro.alerts.bell_refresh_seconds', 60),
        ];

        $company = $user->company;
        $current = Subscription::with('plan:id,name')->where('status', 'active')->orderByDesc('ends_on')->first();

        if ($company->status === CompanyStatus::PastDue) {
            $last = Subscription::orderByDesc('ends_on')->first();
            $suspendOn = $last ? Carbon::parse($last->ends_on)->addDays(\App\Billing\SubscriptionService::GRACE_DAYS + 1) : null;
            $out['subscriptionNotice'] = [
                'tone' => 'red',
                'text' => 'Your subscription has expired.'.($suspendOn ? ' Access will be suspended on '.$suspendOn->format('d M Y').' unless it is renewed.' : ''),
            ];
        } elseif ($current && ($days = $current->daysLeft($company->timezone)) <= 14) {
            $out['subscriptionNotice'] = [
                'tone' => $days <= 7 ? 'amber' : 'blue',
                'text' => "Your {$current->plan?->name} subscription ends {$this->daysText($days)} ({$current->ends_on->format('d M Y')}). Please contact us to renew.",
            ];
        }

        return $out;
    }

    private function daysText(int $days): string
    {
        return match (true) {
            $days < 0 => 'ended',
            $days === 0 => 'today',
            $days === 1 => 'tomorrow',
            default => "in {$days} days",
        };
    }
}
