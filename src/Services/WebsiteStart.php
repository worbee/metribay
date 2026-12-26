<?php

declare(strict_types=1);

namespace Metribay\Core\Services;

use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Metribay\Core\Connectors\ConnectorException;
use Metribay\Core\Connectors\ProviderRequestLimit;
use Metribay\Core\Connectors\SitemapTooLarge;
use Metribay\Core\Contracts\PageSpeedCredentials;
use Metribay\Core\Jobs\CollectSource;
use Metribay\Core\Models\Project;
use Metribay\Core\Models\Source;

/**
 * Starts a project from a website address alone: page speed (when the host runs the PageSpeed key) and the site's
 * sitemap, neither of which needs an account. Also follows a competitor through their sitemap.
 * The website is asked before any database lock is taken.
 */
final readonly class WebsiteStart
{
    public function __construct(private WebsiteLookup $lookup, private PageSpeedCredentials $pageSpeed, private SourceSetupPersistence $persistence, private WorkspaceContext $context) {}

    public function start(string $address): Project
    {
        $site = $this->site($address, fn (string $url) => $this->rejectExistingProject(WebsiteLookup::domain($url)));
        $sources = [];
        if ($this->pageSpeed->managed() && $this->pageSpeed->available()) {
            $sources[] = ['pagespeed', ['url' => $site->url, 'strategy' => 'mobile'], $site->url];
        }
        if ($site->sitemap !== null) {
            // Every page with a change date would become an event at once: hundreds on a first chart. Settings can turn them on.
            $sources[] = ['sitemap', ['url' => $site->sitemap, 'convert_to_events' => false], $site->sitemap];
        }
        $project = $this->persistence->persistProject(fn (): Project => DB::transaction(function () use ($site, $sources): Project {
            $this->rejectExistingProject($site->domain);
            $project = Project::query()->create(['name' => mb_substr($site->domain, 0, 120), 'domain' => $site->domain, 'slug' => ProjectConfiguration::slug($site->domain)]);
            foreach ($sources as [$kind, $config, $name]) {
                $this->source($project, $kind, $config, ProviderCatalog::all()[$kind]['label'].' · '.$name);
            }

            return $project;
        }));
        foreach (Source::query()->where('project_id', $project->id)->orderBy('id')->pluck('id') as $id) {
            $this->import((int) $id);
        }

        return $project;
    }

    /** Adds the competitor's sitemap to the project, with metrics of its own that never mix with the project's. */
    public function follow(Project $project, string $address): Source
    {
        $site = $this->site($address, function (string $url) use ($project): void {
            if ($project->domain !== null && WebsiteLookup::domain('https://'.$project->domain) === WebsiteLookup::domain($url)) {
                throw ValidationException::withMessages(['website' => __('That’s this project’s own website. Enter a competitor’s.')]);
            }
        });
        if ($site->sitemap === null) {
            throw ValidationException::withMessages(['website' => $site->tooLarge ? __(SitemapTooLarge::MESSAGE)
                : __('Metribay found no sitemap at :domain, so it can’t follow this website. Try another competitor.', ['domain' => $site->domain])]);
        }
        $source = $this->persistence->persist(fn (): Source => DB::transaction(function () use ($project, $site): Source {
            $project = Project::query()->where('archived', false)->lockForUpdate()->findOrFail($project->id);
            if (ProjectResources::contains($project->id, 'sitemap', (string) $site->sitemap)) {
                throw ValidationException::withMessages(['website' => __('This project already follows :domain.', ['domain' => $site->domain])]);
            }

            return $this->source($project, 'sitemap', ['url' => $site->sitemap, 'competitor' => true], $site->domain);
        }));
        $this->import((int) $source->id);

        return $source;
    }

    /** @param  Closure(string): mixed  $check  Refuses an address before the website is asked. */
    private function site(string $address, Closure $check): WebsiteLookupResult
    {
        try {
            $url = WebsiteLookup::normalize($address);
        } catch (ConnectorException) {
            throw ValidationException::withMessages(['website' => __('Enter a website address such as example.com.')]);
        }
        $check($url);
        try {
            return $this->lookup->find($url);
        } catch (ProviderRequestLimit $exception) {
            throw ValidationException::withMessages(['website' => __($exception->getMessage())]);
        } catch (ConnectorException) {
            throw ValidationException::withMessages(['website' => __('Metribay couldn’t open :domain. Check the address, and that the website works over HTTPS.', ['domain' => WebsiteLookup::domain($url)])]);
        }
    }

    private function rejectExistingProject(string $domain): void
    {
        $name = Project::query()->where('archived', false)->whereIn('domain', [$domain, 'www.'.$domain])->value('name');
        if ($name !== null) {
            throw ValidationException::withMessages(['website' => __('This workspace already has a project for :domain: :project.', ['domain' => $domain, 'project' => $name])]);
        }
    }

    /** @param  array<string, mixed>  $config */
    private function source(Project $project, string $kind, array $config, string $label): Source
    {
        $config = ProviderCatalog::source($kind, $config, 'UTC');

        return Source::query()->create(['project_id' => $project->id, 'kind' => $kind, 'label' => mb_substr($label, 0, 120), 'connection_id' => null,
            'reporting_timezone' => 'UTC', 'config' => $config, 'identity_hash' => ProviderCatalog::identityHash($kind, $config, 'UTC')]);
    }

    private function import(int $source): void
    {
        CollectSource::dispatch($this->context->id(), $source, true)->afterCommit();
    }
}
