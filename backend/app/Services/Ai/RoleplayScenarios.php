<?php

namespace App\Services\Ai;

/** Everyday roleplay scenarios for Arabic practice (F-037, Lisan Pro). Fixed in code; titles are translated in lang/{en,ar}/ai.php. */
class RoleplayScenarios
{
    /** @var array<string, string> key => brief given to the model */
    private const BRIEFS = [
        'greetings' => 'Two people meet for the first time and introduce themselves: names, where they are from, work or study.',
        'cafe' => 'The learner is a customer in a cafe. You are the waiter: greet them, take the order, say the price.',
        'market' => 'The learner is shopping for fruit and vegetables at a market. You are the seller: prices, amounts, polite haggling.',
        'directions' => 'The learner is lost in a city and asks you, a passer-by, for directions to a museum, a bank or a station.',
        'travel' => 'The learner is at an airport check-in desk. You are the airline employee: passport, luggage, seat, gate.',
        'doctor' => 'The learner visits a clinic with a cold. You are the receptionist, then the doctor: symptoms, simple advice, next appointment. Never give real medical advice beyond rest and seeing a doctor.',
    ];

    /** @return list<string> */
    public function keys(): array
    {
        return array_keys(self::BRIEFS);
    }

    public function exists(?string $key): bool
    {
        return $key !== null && array_key_exists($key, self::BRIEFS);
    }

    public function brief(string $key): string
    {
        return self::BRIEFS[$key];
    }

    public function title(string $key): string
    {
        return __("ai.scenarios.{$key}.title");
    }

    /** @return list<array{key: string, title: string, description: string}> */
    public function all(): array
    {
        return array_map(fn (string $key): array => [
            'key' => $key,
            'title' => $this->title($key),
            'description' => __("ai.scenarios.{$key}.description"),
        ], $this->keys());
    }
}
