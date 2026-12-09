<?php

namespace App\Modules\Admin\Services;

use App\Modules\Shared\Errors\ProblemException;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** A report period: local calendar days `from`..`to` inclusive, as UTC instants [from, to). */
final readonly class ReportRange
{
    private function __construct(
        public CarbonImmutable $from,
        public CarbonImmutable $to,
        public string $fromDate,
        public string $toDate,
        public string $timezone,
    ) {}

    public static function fromRequest(Request $request, int $defaultDays = 30): self
    {
        $data = $request->validate([
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $tz = self::timezone();
        $to = isset($data['to']) ? CarbonImmutable::createFromFormat('!Y-m-d', $data['to'], $tz) : CarbonImmutable::now($tz)->startOfDay();
        $from = isset($data['from']) ? CarbonImmutable::createFromFormat('!Y-m-d', $data['from'], $tz) : $to->subDays($defaultDays - 1);
        if ($from > $to) {
            $from = $to->subDays($defaultDays - 1);
        }
        $max = (int) config('tolbazar.admin.report_max_days');
        if ($from->diffInDays($to) + 1 > $max) {
            throw ProblemException::make(422, 'REPORT_RANGE_TOO_LONG', ['max_days' => $max]);
        }

        return self::days($from, $to);
    }

    /** The last `$n` local days including today. */
    public static function lastDays(int $n): self
    {
        $today = CarbonImmutable::now(self::timezone())->startOfDay();

        return self::days($today->subDays($n - 1), $today);
    }

    private static function days(CarbonImmutable $from, CarbonImmutable $to): self
    {
        return new self($from->utc(), $to->addDay()->utc(), $from->format('Y-m-d'), $to->format('Y-m-d'), $from->getTimezone()->getName());
    }

    public static function timezone(): string
    {
        return (string) config('tolbazar.display_timezone');
    }
}
