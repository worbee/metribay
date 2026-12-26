<?php

declare(strict_types=1);

namespace Metribay\Core\Connectors;

use Carbon\CarbonImmutable;

final class WpOrgConnector extends AbstractConnector
{
    public function collect(SourceConfiguration $source, array $credentials, CarbonImmutable $now): CollectionResult
    {
        $slug = $this->text($source->config['slug'] ?? null, 'WordPress.org plugin slug', 200);
        if (! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug)) {
            throw new ConnectorException('Use a valid WordPress.org plugin slug.');
        }
        if (array_key_exists('limit', $source->config)) {
            $source = new SourceConfiguration($source->kind, array_replace($source->config, ['days' => $source->config['limit']]), $source->reportingTimezone, $source->from);
        }
        [$start, $today] = $this->window($source, $now, 2);
        // The statistics endpoint returns plausible counts for nonexistent slugs.
        $info = $this->json($this->http->request('GET', "https://api.wordpress.org/plugins/info/1.0/{$slug}.json", ['query' => ['fields' => 'active_installs']]), 'WordPress.org plugin information');
        if (isset($info['error']) || ($info['slug'] ?? null) !== $slug) {
            throw new ConnectorException('The WordPress.org plugin was not found.');
        }
        $observed = [];
        // WordPress.org rounds installs down (5,000,000 means five million or more) and rates from 0 to 100, which it shows as stars out of five.
        if (($info['active_installs'] ?? null) !== null) {
            $observed['active_installs'] = (float) $this->count($info['active_installs'], 'WordPress.org plugin information');
        }
        if ($this->count($info['num_ratings'] ?? 0, 'WordPress.org plugin information') > 0) {
            $observed['plugin_rating'] = $this->number($info['rating'] ?? null, 'WordPress.org plugin information', 100) / 20;
        }
        $data = $this->json($this->http->request('GET', 'https://api.wordpress.org/stats/plugin/1.0/downloads.php', [
            'query' => ['slug' => $slug, 'limit' => max(2, (int) $start->diffInDays($today) + 1)],
        ]), 'WordPress.org downloads');
        $daily = [];
        ksort($data);
        foreach ($data as $rawDate => $value) {
            $date = $this->date($rawDate, 'WordPress.org');
            if ($date > $today->toDateString()) {
                throw new ConnectorException('WordPress.org returned a future daily date.');
            }
            $count = $this->count($value, 'WordPress.org');
            if ($date < $start->toDateString()) {
                continue;
            }
            $daily[] = $this->daily('downloads', $date, (float) $count, $date === $today->toDateString());
        }

        foreach ($observed as $metric => $value) {
            $daily[] = $this->daily($metric, $today->toDateString(), $value);
        }

        return new CollectionResult(daily: $daily, replaceDailyDates: [$today->toDateString() => ['active_installs', 'plugin_rating']]);
    }
}
