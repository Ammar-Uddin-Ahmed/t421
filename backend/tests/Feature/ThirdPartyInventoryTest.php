<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * F-090: the published third-party list stays true.
 * - Every external host in the web views, web scripts and mobile app source is either listed on /third-parties or
 *   marked as never contacted.
 * - No advertising, analytics, tracking or crash-reporting SDK is a dependency of the mobile apps or the web build.
 * - No page loads Google Fonts.
 */
class ThirdPartyInventoryTest extends TestCase
{
    use RefreshDatabase;

    private const TRACKER_PACKAGES = [
        'firebase', '@react-native-firebase', 'analytics', 'amplitude', 'mixpanel', 'segment', 'sentry', 'bugsnag',
        'datadog', 'appsflyer', 'adjust', 'branch', 'onesignal', 'facebook', 'fbsdk', 'admob', 'google-mobile-ads',
        'gtag', 'posthog', 'hotjar', 'clarity', 'newrelic', 'expo-tracking-transparency', 'expo-ads',
    ];

    /** @return list<string> */
    private function allowedHosts(): array
    {
        $hosts = collect(config('third_parties.services'))->pluck('hosts')->flatten()
            ->merge(config('third_parties.not_contacted'))
            ->merge(['localhost', '127.0.0.1', '10.0.2.2', 'lisan.test']);

        return $hosts->map(fn (string $h): string => strtolower($h))->unique()->values()->all();
    }

    private function isAllowed(string $host): bool
    {
        $host = strtolower(preg_replace('/^www\./', '', $host));

        // Private network addresses are local development servers (for example a phone on the same Wi-Fi).
        if (preg_match('/^(10|192\.168|172\.(1[6-9]|2\d|3[01]))\./', $host) === 1) {
            return true;
        }

        foreach ($this->allowedHosts() as $allowed) {
            if ($host === $allowed || Str::endsWith($host, '.'.$allowed)) {
                return true;
            }
        }

        return false;
    }

    public function test_every_external_host_in_the_apps_is_published(): void
    {
        $roots = [resource_path('views'), resource_path('js'), resource_path('css'), base_path('../mobile/src')];
        $unlisted = [];

        foreach ($roots as $root) {
            if (! is_dir($root)) {
                continue;
            }
            foreach (File::allFiles($root) as $file) {
                if (! in_array($file->getExtension(), ['php', 'js', 'ts', 'tsx', 'css'], true)) {
                    continue;
                }
                preg_match_all('#https?://([a-z0-9.-]+\.[a-z]{2,}|localhost|\d+\.\d+\.\d+\.\d+)#i', $file->getContents(), $m);
                foreach ($m[1] as $host) {
                    if (! $this->isAllowed($host)) {
                        $unlisted[] = $host.' in '.Str::after($file->getPathname(), dirname(base_path()));
                    }
                }
            }
        }

        $this->assertSame([], array_values(array_unique($unlisted)), 'Add the service to config/third_parties.php (and the published page) or remove the call.');
    }

    public function test_no_tracking_sdk_is_a_dependency_of_any_app(): void
    {
        foreach ([base_path('../mobile/package.json'), base_path('package.json')] as $manifest) {
            $json = json_decode((string) file_get_contents($manifest), true);
            $packages = array_keys(($json['dependencies'] ?? []) + ($json['devDependencies'] ?? []) + ($json['optionalDependencies'] ?? []));

            foreach ($packages as $package) {
                foreach (self::TRACKER_PACKAGES as $tracker) {
                    $this->assertStringNotContainsString($tracker, strtolower($package), "{$package} in {$manifest}");
                }
            }
        }
    }

    public function test_no_page_or_panel_loads_google_fonts(): void
    {
        foreach ([resource_path('views'), app_path()] as $root) {
            foreach (File::allFiles($root) as $file) {
                $this->assertStringNotContainsString('fonts.googleapis.com', $file->getContents(), $file->getFilename());
            }
        }
        $this->assertFileExists(public_path('fonts/fonts.css'));
    }

    public function test_the_list_is_published_on_both_sites_in_both_languages(): void
    {
        config(['lisan.app_hosts' => ['quran' => ['quran.lisan.test'], 'pro' => ['pro.lisan.test']]]);

        $this->get('http://quran.lisan.test/third-parties?lang=en')->assertOk()->assertSee('Alinma Pay')->assertSee('Jitsi')->assertSee('There are no advertising, analytics or tracking tools in any Lisan app.');
        $this->get('http://pro.lisan.test/third-parties?lang=ar')->assertOk()->assertSee('dir="rtl"', false)->assertSee('خدمات الأطراف الخارجية');
        $this->get('http://pro.lisan.test/?lang=en')->assertSee(route('third-parties'), false);
    }
}
