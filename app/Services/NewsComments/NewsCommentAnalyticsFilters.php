<?php

namespace App\Services\NewsComments;

use Carbon\CarbonImmutable;

final readonly class NewsCommentAnalyticsFilters
{
    public function __construct(
        public CarbonImmutable $from,
        public CarbonImmutable $to,
        public string $period,
        public ?int $moderatorId,
        public ?int $newsPostId,
        public bool $compare,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromValidated(array $data): self
    {
        $period = (string) ($data['period'] ?? '');

        if ($period === '') {
            $days = (int) ($data['days'] ?? 30);
            $period = "{$days}d";
        }

        $now = CarbonImmutable::now();

        if ($period === 'custom') {
            $from = CarbonImmutable::parse(
                $data['date_from']
            )->startOfDay();

            $to = CarbonImmutable::parse(
                $data['date_to']
            )->endOfDay();
        } else {
            $days = (int) rtrim($period, 'd');

            $from = $now
                ->startOfDay()
                ->subDays($days - 1);

            $to = $now->endOfDay();
        }

        return new self(
            from: $from,
            to: $to,
            period: $period,
            moderatorId: isset($data['moderator_id'])
            ? (int) $data['moderator_id']
            : null,
            newsPostId: isset($data['news_post_id'])
            ? (int) $data['news_post_id']
            : null,
            compare: filter_var(
                $data['compare'] ?? false,
                FILTER_VALIDATE_BOOLEAN
            ),
        );
    }

    public function days(): int
    {
        return (int) $this->from
            ->startOfDay()
            ->diffInDays($this->to->startOfDay()) + 1;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'period' => $this->period,
            'days' => $this->days(),
            'date_from' => $this->from->toDateString(),
            'date_to' => $this->to->toDateString(),
            'moderator_id' => $this->moderatorId,
            'news_post_id' => $this->newsPostId,
            'compare' => $this->compare,
        ];
    }
}
