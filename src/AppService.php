<?php

declare(strict_types=1);

final class AppService
{
    public const DEFAULT_RESET_TIME = '23:00';

    public function __construct(private readonly AppRepository $repo)
    {
    }

    public function runtimeState(): array
    {
        $settings = $this->repo->getSettings();
        $this->runResetIfDue($settings);
        $settings = $this->repo->getSettings();

        $now = new DateTimeImmutable('now');
        $today = $now->format('Y-m-d');
        $weekday = current_weekday_key();
        $votingEnd = new DateTimeImmutable($today . ' ' . $this->timeSettingForDay($settings, 'voting_end_time_' . $weekday, '16:00:00'));
        $orderEnd = new DateTimeImmutable($today . ' ' . $this->timeSettingForDay($settings, 'order_end_time_' . $weekday, '18:00:00'));

        $dayDisabledByWeekday = ($settings['day_disabled_' . $weekday] ?? '0') === '1';
        $dayDisabled = $dayDisabledByWeekday;

        if ($now < $votingEnd) {
            $phase = 'voting';
        } elseif (!$dayDisabled && $now < $orderEnd) {
            $phase = 'ordering';
        } else {
            $phase = 'closed';
        }

        $activePaypalLink = $this->activePaypalLinkForWeekday($settings, $weekday);

        return [
            'settings' => $settings,
            'phase' => $phase,
            'day_disabled' => $dayDisabled,
            'voting_end' => $votingEnd,
            'order_end' => $orderEnd,
            'paypal_enabled' => isset($activePaypalLink['url']) && trim((string) $activePaypalLink['url']) !== '',
        ];
    }

    public function runResetIfDue(array $settings): void
    {
        $resetTime = trim((string) ($settings['daily_reset_time'] ?? '')) ?: self::DEFAULT_RESET_TIME;
        $lastResetAt = trim((string) ($settings['last_reset_at'] ?? ''));

        $now = new DateTimeImmutable('now');
        $today = $now->format('Y-m-d');
        $todayStart = $today . ' 00:00:00';
        if ($this->repo->hasStaleDailyDataBefore($todayStart)) {
            $sourceWeekday = $this->sourceWeekdayForReset($lastResetAt, $now);
            $winner = $this->winner($settings, weekday: $sourceWeekday);
            $lastSupplierId = $winner ? (string) ((int) ($winner['id'] ?? 0)) : '';
            $this->repo->saveSetting('last_supplier_id_' . $sourceWeekday, $lastSupplierId);
            $this->repo->resetDaily((($settings['reset_daily_note'] ?? '1') === '1'));
            return;
        }

        $todayResetMoment = new DateTimeImmutable($now->format('Y-m-d') . ' ' . $resetTime);

        // Ein nachgeholter Reset vom Vortag zählt nicht für den heutigen Abend.
        $needsReset = $now >= $todayResetMoment
            && ($lastResetAt === '' || new DateTimeImmutable($lastResetAt) < $todayResetMoment);

        if ($needsReset) {
            $winner = $this->winner($settings);
            $lastSupplierId = $winner ? (string) ((int) ($winner['id'] ?? 0)) : '';
            $sourceWeekday = strtolower($now->format('l'));
            $this->repo->saveSetting('last_supplier_id_' . $sourceWeekday, $lastSupplierId);
            $this->repo->resetDaily((($settings['reset_daily_note'] ?? '1') === '1'));
        }
    }

    public function canProceed(string $action, string $ip): bool
    {
        $limits = [
            'vote' => [10, 120],
            'supplier_rating' => [8, 180],
            'order_create' => [6, 180],
            'order_update' => [10, 180],
            'admin_login' => [10, 300],
        ];
        [$max, $window] = $limits[$action] ?? [6, 120];
        $result = $this->repo->upsertRateLimit($action, $ip, $window);
        return (int) $result['request_count'] <= $max;
    }

    public function voteResults(array $settings, ?string $weekday = null): array
    {
        $weekday ??= current_weekday_key();
        $excluded = ($settings['exclude_last_week_supplier_' . $weekday] ?? '0') === '1'
            ? (int) ($settings['last_supplier_id_' . $weekday] ?? 0) : 0;
        return $this->repo->voteResults($excluded, $weekday);
    }

    public function winner(array $settings, ?array $results = null, ?string $weekday = null): ?array
    {
        $manualId = (int) ($settings['manual_winner_supplier_id'] ?? 0);
        $results ??= $this->voteResults($settings, $weekday);
        if ($manualId > 0) {
            // Die Orga kann den Vorwochensieger trotz der automatischen Rotation festlegen.
            $manual = array_column($results, null, 'id')[$manualId]
                ?? array_column($this->repo->voteResults(0, $weekday), null, 'id')[$manualId]
                ?? null;
            if ($manual !== null) {
                return $manual;
            }
        }
        return $this->repo->winner($results);
    }

    private function timeSettingForDay(array $settings, string $dayKey, string $fallback): string
    {
        $dayValue = trim((string) ($settings[$dayKey] ?? ''));
        if ($dayValue !== '') {
            return strlen($dayValue) === 5 ? ($dayValue . ':00') : $dayValue;
        }
        return $fallback;
    }

    /**
     * @return array{id:string,name:string,url:string}|null
     */
    public function activePaypalLinkForWeekday(array $settings, string $weekday): ?array
    {
        $paypalLinks = $this->paypalLinkOptions($settings);
        if ($paypalLinks === []) {
            return null;
        }

        $dayKey = 'paypal_link_active_id_' . $weekday;
        if (array_key_exists($dayKey, $settings)) {
            $dayActiveId = trim((string) $settings[$dayKey]);
            if ($dayActiveId === '') {
                return null;
            }
            foreach ($paypalLinks as $entry) {
                if ($entry['id'] === $dayActiveId) {
                    return $entry;
                }
            }
            return null;
        }

        return null;
    }

    /**
     * @return list<array{id:string,name:string,url:string}>
     */
    public function paypalLinkOptions(array $settings): array
    {
        $raw = (string) ($settings['paypal_links'] ?? '');
        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        $result = [];
        foreach ($decoded as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $id = trim((string) ($entry['id'] ?? ''));
            $name = trim((string) ($entry['name'] ?? ''));
            $url = trim((string) ($entry['url'] ?? ''));
            if ($id === '' || $name === '' || $url === '') {
                continue;
            }
            $result[] = ['id' => $id, 'name' => $name, 'url' => $url];
        }

        return $result;
    }

    private function sourceWeekdayForReset(string $lastResetAt, DateTimeImmutable $now): string
    {
        if ($lastResetAt !== '' && $lastResetAt !== '1970-01-01 00:00:00') {
            try {
                return strtolower((new DateTimeImmutable($lastResetAt))->format('l'));
            } catch (Throwable) {
                // Fallback below.
            }
        }

        return strtolower($now->modify('-1 day')->format('l'));
    }
}
