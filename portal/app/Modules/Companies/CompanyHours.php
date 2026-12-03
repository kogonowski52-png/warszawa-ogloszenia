<?php

namespace App\Modules\Companies;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CompanyHours
{
    public const DAYS = [1 => 'Poniedziałek', 'Wtorek', 'Środa', 'Czwartek', 'Piątek', 'Sobota', 'Niedziela'];

    public const MODES = ['schedule' => 'Według harmonogramu', 'appointment' => 'Po wcześniejszym umówieniu', 'temporary' => 'Tymczasowo zamknięta', 'always' => 'Całodobowo'];

    /** @param array<string|int,mixed> $values
     * @return array<string,list<array{0:int,1:int}>>
     */
    public static function intervals(array $values): array
    {
        $result = [];
        foreach ($values as $day => $text) {
            if ($text === null || trim($text) === '') {
                $result[(string) $day] = [];

                continue;
            }
            $segments = explode(',', $text);
            if (count($segments) > 3) {
                throw ValidationException::withMessages(['weekly' => 'Podaj do trzech przedziałów dziennie.']);
            }
            $times = [];
            foreach ($segments as $segment) {
                if (! preg_match('/\A([01][0-9]|2[0-3]):([0-5][0-9])-(([01][0-9]|2[0-3]):([0-5][0-9])|24:00)\z/', trim($segment), $part)) {
                    throw ValidationException::withMessages(['weekly' => 'Użyj formatu 09:00-17:00. Nocną zmianę rozpisz na dwa dni.']);
                }
                $open = (int) $part[1] * 60 + (int) $part[2];
                $close = $part[3] === '24:00' ? 1440 : (int) $part[4] * 60 + (int) $part[5];
                if ($open >= $close) {
                    throw ValidationException::withMessages(['weekly' => 'Początek przedziału musi poprzedzać koniec.']);
                }
                $times[] = [$open, $close];
            }
            sort($times);
            foreach ($times as $index => [$open]) {
                if ($index > 0 && $times[$index - 1][1] > $open) {
                    throw ValidationException::withMessages(['weekly' => 'Przedziały w jednym dniu powinny być rozłączne.']);
                }
            }
            $result[(string) $day] = $times;
        }

        return $result;
    }

    /** @param array<string,mixed> $data */
    public static function project(int $company, array $data): void
    {
        DB::table('company_hours')->where('company_id', $company)->delete();
        if (($data['hours_mode'] ?? null) === 'always') {
            $data['weekly'] = array_fill(1, 7, [[0, 1440]]);
        } elseif (($data['hours_mode'] ?? null) !== 'schedule') {
            return;
        }
        $rows = [];
        foreach (['weekly', 'holidays'] as $type) {
            foreach ($data[$type] ?? [] as $day => $times) {
                foreach ($times ?: [[null, null]] as [$open, $close]) {
                    $rows[] = ['company_id' => $company, 'weekday' => $type === 'weekly' ? (int) $day : 0,
                        'holiday' => $type === 'weekly' ? null : $day, 'start_minute' => $open, 'end_minute' => $close];
                }
            }
        }
        if ($rows !== []) {
            DB::table('company_hours')->insert($rows);
        }
    }

    public static function openFilter(Builder $query): void
    {
        $now = CarbonImmutable::now(config('portal.display_timezone'));
        $minute = $now->hour * 60 + $now->minute;
        $date = $now->toDateString();
        $query->whereExists(static function ($times) use ($now, $minute, $date): void {
            $times->from('company_hours as hours')->selectRaw('1')->whereColumn('hours.company_id', 'c.id')
                ->where('hours.start_minute', '<=', $minute)->where('hours.end_minute', '>', $minute)
                ->where(static fn ($day) => $day->where('hours.holiday', $date)->orWhere(static fn ($regular) => $regular
                    ->whereNull('hours.holiday')->where('hours.weekday', $now->dayOfWeekIso)
                    ->whereNotExists(static fn ($skip) => $skip->from('company_hours as special')->selectRaw('1')
                        ->whereColumn('special.company_id', 'c.id')->where('special.holiday', $date))));
        });
    }

    /** @param array<string,mixed> $data */
    public static function status(array $data): ?string
    {
        $mode = $data['hours_mode'] ?? null;
        if ($mode === 'appointment' || $mode === 'temporary') {
            return self::MODES[$mode];
        }
        $now = CarbonImmutable::now(config('portal.display_timezone'));
        $special = $data['holidays'][$now->toDateString()] ?? null;
        if ($mode === 'always' && $special === null) {
            return 'Otwarte całodobowo';
        }
        if ($mode !== 'schedule' && $mode !== 'always') {
            return null;
        }
        $today = $special ?? ($data['weekly'][$now->dayOfWeekIso] ?? null);
        if ($today === null) {
            return null;
        }
        $minute = $now->hour * 60 + $now->minute;
        foreach ($today as [$open, $close]) {
            if ($minute >= $open && $minute < $close) {
                return 'Otwarte';
            }
        }

        return 'Zamknięte';
    }

    /** @param list<array{0:int,1:int}> $times */
    public static function text(array $times): string
    {
        return implode(', ', array_map(static fn ($pair) => implode('-', array_map(static fn ($minute) => sprintf('%02d:%02d', intdiv($minute, 60), $minute % 60), $pair)), $times));
    }
}
