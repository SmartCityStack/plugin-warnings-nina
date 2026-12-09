<?php

namespace SmartCityStack\WarningsNina;

use App\Models\NinaRegionSetting;
use App\Services\Warnings\WarningSource;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class NinaWarningSource implements WarningSource
{
    private const API_URL = 'https://warnung.bund.de/api31';

    public function name(): string
    {
        return 'NINA';
    }

    public function warnings(): array
    {
        $warnings = [];
        $unavailable = [];
        $regions = array_column(NinaRegionSetting::current()->regions, 'ars');
        foreach ($this->getWarnings($regions) as $region => $entries) {
            if ($entries === null) {
                $unavailable[] = (string) $region;
                continue;
            }
            foreach ($entries as $entry) {
                $warnings[] = [...$entry, 'regions' => [(string) $region]];
            }
        }

        return ['warnings' => $warnings, 'unavailable_regions' => $unavailable];
    }

    /**
     * @param list<string> $regionCodes
     * @return array<array-key, list<array>|null>
     */
    private function getWarnings(array $regionCodes): array
    {
        $feeds = [];
        $missing = [];
        foreach ($regionCodes as $code) {
            $cached = Cache::get('nina:dashboard:' . $code);
            if ($cached === null) {
                $missing[] = $code;
            }
            $feeds[$code] = $cached;
        }

        if ($missing !== []) {
            $responses = Http::pool(function (Pool $pool) use ($missing): void {
                foreach ($missing as $code) {
                    $pool->as($code)->acceptJson()->connectTimeout(2)->timeout(3)
                        ->get(self::API_URL . '/dashboard/' . $code . '.json');
                }
            }, concurrency: 10);

            foreach ($missing as $code) {
                $response = $responses[$code] ?? null;
                $feeds[$code] = $response instanceof Response ? $this->parseWarnings($response) : false;
                Cache::put('nina:dashboard:' . $code, $feeds[$code], 60);
            }
        }

        $now = now();
        foreach ($feeds as $code => $warnings) {
            $feeds[$code] = $warnings === false ? null : array_values(array_filter($warnings, fn (array $warning) =>
                $warning['ends_at'] === null || CarbonImmutable::parse($warning['ends_at'])->greaterThan($now)
            ));
        }

        return $feeds;
    }

    private function parseWarnings(Response $response): array|false
    {
        $entries = $response->json();
        if (!$response->ok() || !is_array($entries) || !array_is_list($entries)) {
            return false;
        }

        $warnings = [];
        foreach ($entries as $entry) {
            $data = data_get($entry, 'payload.data');
            $id = data_get($entry, 'payload.id') ?? data_get($entry, 'id');
            $title = data_get($data, 'headline');
            if (!is_string($id) || $id === '' || !is_string($title) || trim($title) === '') {
                continue;
            }

            $messageType = data_get($data, 'msgType') ?? data_get($entry, 'type');
            if (is_string($messageType) && strcasecmp($messageType, 'cancel') === 0) {
                continue;
            }

            $source = data_get($data, 'provider');
            $severity = data_get($data, 'severity');
            $description = data_get($data, 'description');
            $warnings[] = [
                'id' => $id,
                'title' => $title,
                'description' => is_string($description) ? $description : '',
                'source' => is_string($source) && $source !== '' ? $source : 'NINA',
                'type' => is_string($severity) ? strtolower($severity) : 'unknown',
                'infoLink' => $source === 'MOWAS' ? 'https://warnung.bund.de/meldungen/' . rawurlencode($id) : null,
                'starts_at' => $this->formatDate(data_get($entry, 'onset') ?? data_get($data, 'onset')),
                'ends_at' => $this->formatDate(data_get($entry, 'expires') ?? data_get($data, 'expires')),
            ];
        }

        return $warnings;
    }

    private function formatDate(mixed $value): ?string
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}T/', $value)) {
            return null;
        }

        try {
            return CarbonImmutable::parse($value)->toIso8601String();
        } catch (InvalidFormatException) {
            return null;
        }
    }
}
