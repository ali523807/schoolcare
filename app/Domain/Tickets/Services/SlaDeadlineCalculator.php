<?php

namespace App\Domain\Tickets\Services;

use App\Models\BusinessHour;
use App\Models\SchoolHoliday;
use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class SlaDeadlineCalculator
{
    public function addBusinessMinutes(Tenant $tenant, CarbonInterface $start, int $minutes): CarbonImmutable
    {
        $cursor = CarbonImmutable::parse($start)->setTimezone($tenant->timezone);
        $hours = BusinessHour::query()->get()->keyBy('weekday');
        if ($hours->isEmpty()) {
            $hours = $this->defaultHours();
        }
        $holidays = SchoolHoliday::query()->pluck('holiday_date')->map(fn ($date) => CarbonImmutable::parse($date)->toDateString())->flip();

        while ($minutes > 0) {
            $schedule = $hours->get($cursor->dayOfWeekIso);
            if (! $schedule || $schedule->is_closed || $holidays->has($cursor->toDateString())) {
                $cursor = $cursor->addDay()->startOfDay();

                continue;
            }
            $open = $cursor->setTimeFromTimeString($schedule->opens_at);
            $close = $cursor->setTimeFromTimeString($schedule->closes_at);
            if ($cursor->lt($open)) {
                $cursor = $open;
            }
            if ($cursor->gte($close)) {
                $cursor = $cursor->addDay()->startOfDay();

                continue;
            }
            $available = (int) $cursor->diffInMinutes($close);
            $consume = min($minutes, $available);
            $cursor = $cursor->addMinutes($consume);
            $minutes -= $consume;
        }

        return $cursor->utc();
    }

    private function defaultHours(): Collection
    {
        return collect(range(1, 7))->mapWithKeys(fn (int $weekday): array => [$weekday => (object) [
            'opens_at' => '09:00',
            'closes_at' => '17:00',
            'is_closed' => $weekday > 5,
        ]]);
    }
}
