<?php

namespace Database\Factories;

use App\Enums\ContentArea;
use App\Models\ContentDraftRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ContentDraftRequest> */
class ContentDraftRequestFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'requested_by' => User::factory()->admin(),
            'kind' => 'explanation',
            'area' => ContentArea::Akhlaq,
            'topic' => 'TEST '.fake()->words(3, true),
            'audience' => 'all',
            'app' => null,
            'languages' => ['en'],
            'based_on' => [],
            'status' => ContentDraftRequest::STATUS_QUEUED,
        ];
    }
}
