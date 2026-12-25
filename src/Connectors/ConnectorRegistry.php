<?php

declare(strict_types=1);

namespace Metribay\Core\Connectors;

final readonly class ConnectorRegistry
{
    public function __construct(private SafeHttpClient $http) {}

    /** @return list<string> */
    public function kinds(): array
    {
        return ['umami', 'plausible', 'matomo', 'ga4', 'gsc', 'bing', 'wporg', 'github', 'github_releases', 'feed', 'sitemap', 'uptimerobot', 'pagespeed', 'azure_devops', 'paddle', 'stripe', 'bluesky', 'mastodon', 'posthog', 'prestashop'];
    }

    /** A public feed or sitemap, whose address can be checked before the source is added. */
    public function content(string $kind): ContentConnector
    {
        return $kind === 'sitemap' ? new SitemapConnector($this->http) : new FeedConnector($this->http);
    }

    /** The GitHub connector, which also lists deployment environments. */
    public function github(): GitHubConnector
    {
        return new GitHubConnector($this->http);
    }

    /** The connector that lists deployment environments for this provider, if it imports deployments. */
    public function environments(string $kind): ListsDeploymentEnvironments
    {
        return match ($kind) {
            'github' => $this->github(),
            'azure_devops' => new AzureDevOpsConnector($this->http),
            default => throw new ConnectorException('This provider does not import deployments.'),
        };
    }

    public function for(string $kind): Connector
    {
        return match ($kind) {
            'umami' => new UmamiConnector($this->http),
            'plausible' => new PlausibleConnector($this->http),
            'matomo' => new MatomoConnector($this->http),
            'ga4' => new Ga4Connector($this->http),
            'gsc' => new GscConnector($this->http),
            'bing' => new BingConnector($this->http),
            'wporg' => new WpOrgConnector($this->http),
            'github' => new GitHubConnector($this->http),
            'github_releases' => new GitHubReleasesConnector($this->http),
            'feed' => new FeedConnector($this->http),
            'sitemap' => new SitemapConnector($this->http),
            'uptimerobot' => new UptimeRobotConnector($this->http),
            'pagespeed' => new PageSpeedConnector($this->http),
            'paddle' => new PaddleConnector($this->http),
            'stripe' => new StripeConnector($this->http),
            'prestashop' => new PrestaShopConnector($this->http),
            'azure_devops' => new AzureDevOpsConnector($this->http),
            'bluesky' => new BlueskyConnector($this->http),
            'mastodon' => new MastodonConnector($this->http),
            'posthog' => new PostHogConnector($this->http),
            default => throw new ConnectorException('Unsupported source provider.'),
        };
    }
}
