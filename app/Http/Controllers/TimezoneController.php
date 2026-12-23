<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Throwable;

final class TimezoneController extends Controller
{
    private const CACHE_KEY = 'app:timezones:list';
    private const CACHE_TTL_SECONDS = 86400; // 24 hours

    public function getTimezones(): JsonResponse
    {
        $timezones = Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, static function (): array {
            $now = new DateTimeImmutable('now');
            $items = [];

            foreach (DateTimeZone::listIdentifiers() as $identifier) {
                try {
                    $dateTime = $now->setTimezone(new DateTimeZone($identifier));
                } catch (Throwable) {
                    continue;
                }

                $offsetSeconds = $dateTime->getOffset();
                $hours = intdiv($offsetSeconds, 3600);
                $minutes = intdiv(abs($offsetSeconds % 3600), 60);
                $sign = $offsetSeconds >= 0 ? '+' : '-';

                $items[] = [
                    'name' => $identifier,
                    'utcOffset' => sprintf('GMT%s%02d:%02d', $sign, abs($hours), $minutes),
                    'abbreviation' => $dateTime->format('T'),
                    '_offsetSeconds' => $offsetSeconds,
                ];
            }

            usort($items, static fn (array $a, array $b): int =>
                ($a['_offsetSeconds'] <=> $b['_offsetSeconds']) ?: strcmp($a['name'], $b['name'])
            );

            return array_map(static fn (array $item): array => [
                'name' => $item['name'],
                'utcOffset' => $item['utcOffset'],
                'abbreviation' => $item['abbreviation'],
            ], $items);
        });

        return response()->json($timezones)
            ->header('Cache-Control', 'public, max-age=86400');
    }
}
