<?php

namespace App\Modules\Administration;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final readonly class AdminPeriod
{
    public const OPTIONS = ['today' => 'Dzisiaj', 'week' => 'Ostatnie 7 dni', 'month' => 'Ostatnie 30 dni',
        'calendar' => 'Bieżący miesiąc', 'previous' => 'Poprzedni miesiąc', 'custom' => 'Własny zakres'];

    private function __construct(
        public string $key,
        public CarbonImmutable $from,
        public CarbonImmutable $until,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $values = $request->validate([
            'period' => ['nullable', Rule::in(array_keys(self::OPTIONS))],
            'from' => ['required_if:period,custom', 'nullable', 'date_format:Y-m-d'],
            'until' => ['required_if:period,custom', 'nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $key = $values['period'] ?? 'week';
        $today = CarbonImmutable::today((string) config('portal.display_timezone'));
        [$from, $until] = match ($key) {
            'today' => [$today, $today->addDay()],
            'month' => [$today->subDays(29), $today->addDay()],
            'calendar' => [$today->startOfMonth(), $today->addDay()],
            'previous' => [$today->startOfMonth()->subMonth(), $today->startOfMonth()],
            'custom' => [CarbonImmutable::parse($values['from'], $today->timezone),
                CarbonImmutable::parse($values['until'], $today->timezone)->addDay()],
            default => [$today->subDays(6), $today->addDay()],
        };
        if ($from->diffInDays($until) > 93 || $until->gt($today->addDay())) {
            throw ValidationException::withMessages(['until' => 'Wybierz zakres do 93 dni, kończący się najpóźniej dzisiaj.']);
        }

        return new self($key, $from, $until);
    }

    public function comparison(): self
    {
        return new self('comparison', $this->from->subDays((int) $this->from->diffInDays($this->until)), $this->from);
    }

    /** @return array{from:string,until:string} */
    public function days(): array
    {
        return ['from' => $this->from->toDateString(), 'until' => $this->until->subDay()->toDateString()];
    }

    /** @return array{CarbonImmutable,CarbonImmutable} */
    public function utc(): array
    {
        return [$this->from->utc(), $this->until->utc()];
    }
}
