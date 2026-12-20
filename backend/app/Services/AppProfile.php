<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Track;

/**
 * Which branded site this request is for: Lisan Pro, Lisan Quran, or the combined site.
 * Two separate websites run on one backend: a request is matched by its host (and port) against config
 * lisan.app_hosts, e.g. pro.lisan.example and quran.lisan.example, or locally 127.0.0.1:8421 and 127.0.0.1:8422.
 * When no host matches, LISAN_APP decides (default: combined). Unknown values fall back to combined.
 */
class AppProfile
{
    public function key(): string
    {
        $host = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request()->getHttpHost();

        // The mobile apps share one API host and say which app they are. This hint only narrows what is shown:
        // server flags can be switched OFF per app but never ON (see App\Services\Features). It is read before the
        // host, so both apps get their own content scope (F-104) even when the API host is also one site's host.
        if ($host !== null && request()->is('api/*')) {
            $hinted = strtolower((string) request()->header('X-Lisan-App'));
            if (in_array($hinted, ['pro', 'quran'], true)) {
                return $hinted;
            }
        }

        foreach ((array) config('lisan.app_hosts') as $key => $hosts) {
            if ($host !== null && in_array(strtolower($host), array_map('strtolower', array_filter((array) $hosts)), true)) {
                return $key;
            }
        }

        $key = (string) config('lisan.app');

        return array_key_exists($key, config('lisan.apps')) ? $key : 'combined';
    }

    /** @return array{variant: string, name: string, accent: string, accent_hex: string, data_app: string} */
    public function toArray(): array
    {
        return ['variant' => $this->key(), ...config('lisan.apps.'.$this->key())];
    }

    /** Value for <html data-app="...">; the CSS in resources/css/app.css maps it to the accent. */
    public function dataApp(): string
    {
        return $this->toArray()['data_app'];
    }

    public function isSplit(): bool
    {
        return $this->key() !== 'combined';
    }

    public function isQuran(): bool
    {
        return $this->key() === 'quran';
    }

    /** The one track this site shows, or null on the combined site. */
    public function trackCode(): ?string
    {
        return match ($this->key()) {
            'pro' => Track::PRO,
            'quran' => Track::QURAN,
            default => null,
        };
    }

    /** True when this site may show the given track. */
    public function shows(?Track $track): bool
    {
        return $this->trackCode() === null || $track?->code === $this->trackCode();
    }

    /**
     * F-104: true when this app shows the course. Decided by the course's app scope (pro, quran or both), so a course
     * for both apps appears in both. Every enrolment and course listing goes through this or Course::visibleIn().
     */
    public function showsCourse(?Course $course): bool
    {
        return $course !== null && $course->isVisibleIn($this->key());
    }

    /** Base URL of the sister site that shows the given track, when configured. */
    public function urlFor(string $trackCode): ?string
    {
        $key = $trackCode === Track::QURAN ? 'quran' : 'pro';

        return config("lisan.app_urls.{$key}") ?: null;
    }
}
