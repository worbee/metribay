<?php

namespace Metribay\Core\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Metribay\Core\Connectors\AbstractConnector;
use Metribay\Core\Connectors\ConnectorException;
use Metribay\Core\Connectors\ConnectorRegistry;
use Metribay\Core\Connectors\ContentUrl;
use Metribay\Core\Connectors\DeploymentAccess;
use Metribay\Core\Connectors\DiscoveryException;
use Metribay\Core\Connectors\GitHubRepositoryUnavailable;
use Metribay\Core\Connectors\PostHogClient;
use Metribay\Core\Connectors\ProviderRequestLimit;
use Metribay\Core\Connectors\RequestLimited;
use Metribay\Core\Connectors\ResourceDiscovery;
use Metribay\Core\Connectors\SafeHttpClient;
use Metribay\Core\Connectors\SitemapTooLarge;
use Metribay\Core\Contracts\ConnectionCredentials;
use Metribay\Core\Contracts\GoogleAuthorization;
use Metribay\Core\Contracts\ManagedSources;
use Metribay\Core\Contracts\PageSpeedCredentials;
use Metribay\Core\Contracts\WorkspaceAccess;
use Metribay\Core\Jobs\CollectSource;
use Metribay\Core\Models\Connection;
use Metribay\Core\Models\Project;
use Metribay\Core\Models\Source;
use Metribay\Core\Models\Workspace;
use Metribay\Core\Services\ProjectResources;
use Metribay\Core\Services\ProviderCatalog;
use Metribay\Core\Services\SourceSetupPersistence;
use Metribay\Core\Services\WorkspaceContext;

class SourceSetupController
{
    /** Session root for unfinished setup state. Setup is never resumed after the user leaves it. */
    public const SESSION_KEY = 'source_setup';

    private function authorize(Request $request, string $ability = 'edit'): void
    {
        abort_unless(app(WorkspaceAccess::class)->allows($request->user(), app(WorkspaceContext::class)->current(), $ability), 403);
    }

    private function key(Request $request): string
    {
        return self::SESSION_KEY.'.'.$request->user()->getAuthIdentifier().'.'.app(WorkspaceContext::class)->id();
    }

    public function google(Request $request): RedirectResponse
    {
        $this->authorize($request, 'manage_connections');
        $draft = $request->session()->get($this->key($request), []);
        abort_unless(in_array($draft['kind'] ?? '', ['ga4', 'gsc'], true), 409);

        return $this->googleConsent($request, $draft['kind']);
    }

    /** Renews a Google connected account in place, so its data sources keep their account. */
    public function googleReconnect(Request $request): RedirectResponse
    {
        $this->authorize($request, 'manage_connections');
        $connection = Connection::query()->whereIn('kind', ['ga4', 'gsc'])->findOrFail($request->route('connection'));

        return $this->googleConsent($request, $connection->kind, (int) $connection->id);
    }

    private function googleConsent(Request $request, string $kind, ?int $connection = null): RedirectResponse
    {
        $client = app(GoogleAuthorization::class)->client();
        $state = Str::random(64);
        $request->session()->put('metribay_google', ['state' => $state, 'user' => $request->user()->getAuthIdentifier(), 'workspace' => app(WorkspaceContext::class)->id(), 'kind' => $kind, 'client_id' => $client['client_id'], 'expires' => time() + 600] + ($connection === null ? [] : ['connection' => $connection]));
        $scope = $kind === 'ga4' ? 'https://www.googleapis.com/auth/analytics.readonly' : 'https://www.googleapis.com/auth/webmasters.readonly';

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query(['client_id' => $client['client_id'], 'redirect_uri' => $client['redirect_uri'], 'response_type' => 'code', 'scope' => $scope, 'access_type' => 'offline', 'prompt' => 'consent', 'state' => $state]));
    }

    /** Default name of a Google account connected through the browser; the product name tells GSC and GA4 accounts apart. */
    public static function googleAccountName(string $kind): string
    {
        return ($kind === 'gsc' ? 'GSC' : 'GA4').' · '.now()->format('d M H:i:s');
    }

    public function googleReturn(Request $request, SafeHttpClient $http): RedirectResponse
    {
        $state = $request->session()->get('metribay_google', []);
        $workspace = Workspace::query()->findOrFail($state['workspace'] ?? null);

        return app(WorkspaceContext::class)->run($workspace, fn () => $this->googleCallback($request, $http));
    }

    public function googleCallback(Request $request, SafeHttpClient $http): RedirectResponse
    {
        $this->authorize($request, 'manage_connections');
        $state = $request->session()->pull('metribay_google', []);
        abort_unless(($state['expires'] ?? 0) >= time() && ($state['workspace'] ?? null) === app(WorkspaceContext::class)->id() && ($state['user'] ?? null) === $request->user()->getAuthIdentifier() && is_string($request->input('state')) && hash_equals($state['state'] ?? '', $request->input('state')), 403);
        $reconnect = isset($state['connection']) ? (int) $state['connection'] : null;
        $target = $reconnect === null ? route('metribay.sources.create', app(WorkspaceContext::class)->current()->slug)
            : route('metribay.settings', ['workspace' => app(WorkspaceContext::class)->current()->slug, 'tab' => 'accounts']).'#connection-'.$reconnect;
        if (! $request->filled('code')) {
            return redirect($target)->withErrors(['account' => __('Google access was not granted. Try again or use another account.')]);
        }
        $authorization = app(GoogleAuthorization::class);
        $client = $authorization->client();
        abort_unless(($state['client_id'] ?? null) === $client['client_id'], 409, __('Google app configuration changed. Start again.'));
        try {
            $response = $http->request('POST', 'https://oauth2.googleapis.com/token', ['form_params' => ['client_id' => $client['client_id'], 'client_secret' => $client['client_secret'], 'code' => $request->input('code'), 'redirect_uri' => $client['redirect_uri'], 'grant_type' => 'authorization_code']]);
            $credentials = $authorization->credentials((string) $response->json('refresh_token'));
            if (! $response->successful()) {
                throw new \RuntimeException;
            }
            if ($reconnect !== null) {
                return $this->finishGoogleReconnect($reconnect, $state['kind'], $credentials, $target);
            }
            $connection = new Connection(['workspace_id' => app(WorkspaceContext::class)->id(), 'kind' => $state['kind'], 'name' => self::googleAccountName($state['kind'])]);
            $connection->storeSecrets($credentials);
            $connection->save();
            $previous = $request->session()->get($this->key($request), []);
            $draft = array_intersect_key($previous, ['project_id' => true]) + ['kind' => $state['kind'], 'connection_id' => $connection->id, 'step' => 'resources', 'expires' => time() + 3600];
            $request->session()->put($this->key($request), $draft);
        } catch (ProviderRequestLimit $exception) {
            return redirect($target)->withErrors(['account' => $exception->getMessage()]);
        } catch (\Throwable) {
            return redirect($target)->withErrors(['account' => __('Google could not connect. Try again and allow read access.')]);
        }

        return redirect($target);
    }

    /**
     * Checks the new authorization against every site or property the account's data sources use, then replaces the saved one.
     * Signing in with a Google account that lacks access keeps the old authorization, so working data sources never lose access.
     *
     * @param  array<string, mixed>  $values
     */
    private function finishGoogleReconnect(int $id, string $kind, array $values, string $target): RedirectResponse
    {
        $connection = Connection::query()->where('kind', $kind)->findOrFail($id);
        $sources = Source::query()->with('project')->where('connection_id', $connection->id)->orderBy('id')->get();
        $candidate = $connection->replicate();
        $candidate->storeSecrets($values);
        try {
            $missing = $this->inaccessibleGoogleResources($kind, app(ConnectionCredentials::class)->resolve($candidate), $sources);
        } catch (ProviderRequestLimit $exception) {
            return redirect($target)->withErrors(['account' => $exception->getMessage()]);
        } catch (\Throwable) {
            return redirect($target)->withErrors(['account' => __('Google could not confirm access with this sign-in. Try again and allow read access.')]);
        }
        if ($missing !== []) {
            return redirect($target)->withErrors(['account' => __('This Google account cannot read :resources. Sign in with the Google account that has access. The saved access was not changed.', ['resources' => implode(', ', $missing)])]);
        }
        DB::transaction(function () use ($connection, $values): void {
            $fresh = Connection::query()->lockForUpdate()->findOrFail($connection->id);
            $fresh->storeSecrets($values);
            $fresh->forceFill(['version' => $fresh->version + 1])->save();
        });
        $queued = 0;
        foreach ($sources as $source) {
            if ($source->enabled && ! $source->project?->archived) {
                CollectSource::dispatch(app(WorkspaceContext::class)->id(), $source->id);
                $queued++;
            }
        }

        return redirect($target)->with('status', trans_choice('{0} Google account reconnected.|{1} Google account reconnected. Collection restarted for :count data source.|[2,*] Google account reconnected. Collection restarted for :count data sources.', $queued, ['count' => $queued]));
    }

    /**
     * @param  array<string, mixed>  $credentials
     * @param  Collection<int, Source>  $sources
     * @return list<string> Sites or properties the data sources use that these credentials cannot read.
     */
    private function inaccessibleGoogleResources(string $kind, array $credentials, Collection $sources): array
    {
        $discovery = app(ResourceDiscovery::class);
        $missing = [];
        if ($kind === 'gsc') {
            // Listing sites also proves the new authorization works when no data source uses the account yet.
            $visible = array_column($discovery->discover('gsc', $credentials), 'id');
            foreach ($sources as $source) {
                $site = (string) ($source->config['site_url'] ?? '');
                if (! in_array($site, $visible, true)) {
                    $missing[] = $site;
                }
            }

            return array_values(array_unique($missing));
        }
        if ($sources->isEmpty()) {
            $discovery->discover('ga4', $credentials);

            return [];
        }
        foreach ($sources as $source) {
            $property = (string) ($source->config['property_id'] ?? '');
            try {
                $discovery->googleTimezone($credentials, $property);
            } catch (ProviderRequestLimit $exception) {
                throw $exception;
            } catch (\Throwable) {
                $missing[] = __('GA4 property :id', ['id' => $property]);
            }
        }

        return array_values(array_unique($missing));
    }

    public function show(Request $request): View|RedirectResponse
    {
        $this->authorize($request);
        $draft = $request->session()->get($this->key($request), []);
        if ($request->filled('project')) {
            // Every "Add data source" click starts a fresh setup for that project.
            $project = Project::query()->where('archived', false)->findOrFail($request->integer('project'));
            $draft = ['project_id' => $project->id, 'expires' => time() + 3600];
        } elseif (($draft['expires'] ?? 0) < time() || ! isset($draft['project_id'])) {
            $request->session()->forget($this->key($request));

            return redirect()->route('metribay.dashboard', app(WorkspaceContext::class)->current()->slug)->with('status', __('Data source setup ended. Open a project and choose Add data source to start again.'));
        }
        $project = Project::query()->where('archived', false)->find($draft['project_id']);
        if (! $project) {
            $request->session()->forget($this->key($request));

            return redirect()->route('metribay.dashboard', app(WorkspaceContext::class)->current()->slug)->with('status', __('That project is no longer available.'));
        }
        $providers = ProviderCatalog::all();
        if (! app(WorkspaceAccess::class)->allows($request->user(), app(WorkspaceContext::class)->current(), 'manage_access')) {
            $providers = array_diff_key($providers, array_flip(ProviderCatalog::REVENUE_PROVIDERS));
        }
        if (ProviderCatalog::revenue($draft['kind'] ?? '')) {
            $this->authorize($request, 'manage_access');
        }
        $request->session()->put($this->key($request), $draft);
        $added = isset($draft['kind']) ? ProjectResources::added($project->id, $draft['kind']) : [];
        $paused = isset($draft['kind']) ? ProjectResources::pausedWithoutAccount($project->id, $draft['kind']) : [];
        foreach ($draft['resources'] ?? [] as $index => $resource) {
            $resourceKey = ProjectResources::key($draft['kind'], (string) $resource['id']);
            $draft['resources'][$index]['added'] = ProjectResources::once($draft['kind']) && in_array($resourceKey, $added, true);
            $draft['resources'][$index]['paused_source'] = $draft['resources'][$index]['added'] ? ($paused[$resourceKey] ?? null) : null;
        }

        return view('metribay::source-setup', ['providerCounts' => $project->sources()->get(['kind'])->countBy('kind'), 'draft' => $draft, 'providers' => $providers, 'project' => $project, 'googleAuthorization' => app(GoogleAuthorization::class), 'connections' => Connection::query()->where('kind', $draft['kind'] ?? '')->orderBy('name')->get(),
            'managedOffers' => ($draft['step'] ?? 'provider') === 'provider' ? app(ManagedSources::class)->offers(app(WorkspaceContext::class)->current(), $project) : []]);
    }

    public function update(Request $request, ResourceDiscovery $discovery): RedirectResponse
    {
        $this->authorize($request);
        $key = $this->key($request);
        $draft = $request->session()->get($key, []);
        if (($draft['expires'] ?? 0) < time()) {
            $draft = [];
        }
        $action = $request->string('action')->toString();
        if ($action === 'restart') {
            $draft = array_intersect_key($draft, ['project_id' => true]);
        } elseif ($action === 'provider') {
            $draft = $this->recover($request, $draft, $action);
            if (! isset($draft['project_id'])) {
                return $this->restart($request);
            }
            $values = $request->validate(['kind' => ['required', Rule::in(array_keys(ProviderCatalog::all()))]]);
            if (ProviderCatalog::revenue($values['kind'])) {
                $this->authorize($request, 'manage_access');
            }
            $draft = array_intersect_key($draft, ['project_id' => true]) + ['kind' => $values['kind'], 'step' => ProviderCatalog::requiresConnection($values['kind']) || ProviderCatalog::connectionOptional($values['kind']) ? 'account' : 'resources'];
        } else {
            $draft = $this->recover($request, $draft, $action);
            if (! isset($draft['kind'], $draft['project_id'])) {
                return $this->restart($request);
            }
            $kind = $draft['kind'];
            if (ProviderCatalog::revenue($kind)) {
                $this->authorize($request, 'manage_access');
            }
            if ($action === 'account') {
                unset($draft['resource'], $draft['resources'], $draft['listed'], $draft['discovery_error']);
                if ($request->filled('connection_id')) {
                    $connection = Connection::query()->where('kind', $kind)->findOrFail($request->integer('connection_id'));
                } else {
                    $this->authorize($request, 'manage_connections');
                    $credentials = ProviderCatalog::credentials($kind, $request->input('values', []));
                    $connection = new Connection(['workspace_id' => app(WorkspaceContext::class)->id(), 'kind' => $kind, 'name' => ProviderCatalog::all()[$kind]['label'].' · '.now()->format('d M H:i:s')]);
                    $connection->storeSecrets($credentials);
                    $connection->save();
                }
                $draft['connection_id'] = $connection->id;
                $draft['step'] = 'resources';
                try {
                    if (! app(WorkspaceAccess::class)->allows($request->user(), app(WorkspaceContext::class)->current(), 'manage_connections')) {
                        throw new \RuntimeException;
                    }
                    $draft['resources'] = $kind === 'pagespeed' ? [] : $discovery->discover($kind, app(ConnectionCredentials::class)->resolve($connection));
                    $draft['listed'] = true;
                    unset($draft['discovery_error']);
                } catch (DiscoveryException $exception) {
                    $draft['discovery_error'] = $exception->getMessage();
                } catch (ProviderRequestLimit|RequestLimited $exception) {
                    $draft['discovery_error'] = $exception->getMessage();
                } catch (\Throwable) {
                    $draft['discovery_error'] = self::revenueKeyHint($kind)
                        ?? __('Use manual entry below, or ask an owner to list resources and check account access.');
                }
            } elseif ($action === 'skip') {
                abort_unless(ProviderCatalog::connectionOptional($kind), 422);
                unset($draft['connection_id'], $draft['resource'], $draft['resources'], $draft['listed'], $draft['discovery_error']);
                $draft['step'] = 'resources';
            } elseif ($action === 'discover') {
                if ($kind !== 'wporg') {
                    $this->authorize($request, 'manage_connections');
                }
                if (ProviderCatalog::connectionOptional($kind) && ! isset($draft['connection_id'])) {
                    throw ValidationException::withMessages(['resource' => __('Add a personal access token to list repositories, or enter the repository manually.')]);
                }
                $request->validate(['search' => ['nullable', 'string', 'max:120']]);
                try {
                    $credentials = $kind === 'wporg' ? [] : app(ConnectionCredentials::class)->resolve(Connection::query()->where('kind', $kind)->findOrFail($draft['connection_id'] ?? null));
                    $draft['search'] = (string) $request->input('search', '');
                    $draft['resources'] = $discovery->discover($kind, $credentials, $draft['search']);
                    $draft['listed'] = true;
                    unset($draft['discovery_error']);
                } catch (DiscoveryException $exception) {
                    throw ValidationException::withMessages(['resource' => $exception->getMessage()]);
                } catch (ProviderRequestLimit|RequestLimited $exception) {
                    throw ValidationException::withMessages(['resource' => $exception->getMessage()]);
                } catch (\Throwable) {
                    throw ValidationException::withMessages(['resource' => self::revenueKeyHint($kind)
                        ?? __('Unable to list resources. Check account access, retry, or use manual entry below.')]);
                }
            } elseif ($action === 'resource') {
                $request->validate(['resource' => ['required', 'integer', 'min:0']]);
                abort_if($kind === 'pagespeed', 422);
                $draft['resource'] = $draft['resources'][$request->integer('resource')] ?? null;
                abort_unless($draft['resource'], 422);
                $this->rejectAddedResource($draft);
                if ($kind === 'ga4') {
                    $this->authorize($request, 'manage_connections');
                    $connection = Connection::query()->where('kind', $kind)->findOrFail($draft['connection_id'] ?? null);
                    try {
                        $draft['resource']['timezone'] = $discovery->googleTimezone(app(ConnectionCredentials::class)->resolve($connection), $draft['resource']['id']);
                    } catch (ProviderRequestLimit $exception) {
                        throw ValidationException::withMessages(['resource' => $exception->getMessage()]);
                    } catch (\Throwable) {
                        throw ValidationException::withMessages(['resource' => __('Unable to read this property’s reporting timezone. Retry or use manual entry.')]);
                    }
                }
                if ($kind === 'posthog') {
                    $this->authorize($request, 'manage_connections');
                    $connection = Connection::query()->where('kind', $kind)->findOrFail($draft['connection_id'] ?? null);
                    try {
                        $draft['resource']['timezone'] = $discovery->postHogTimezone(app(ConnectionCredentials::class)->resolve($connection), $draft['resource']['id']);
                    } catch (ProviderRequestLimit $exception) {
                        throw ValidationException::withMessages(['resource' => $exception->getMessage()]);
                    } catch (\Throwable) {
                        throw ValidationException::withMessages(['resource' => __('Unable to read this project’s timezone. Retry or use manual entry.')]);
                    }
                }
                $draft = $this->deploymentEnvironments($request, $draft);
                $draft['step'] = 'confirm';
            } elseif ($action === 'page_speed') {
                abort_unless($kind === 'pagespeed', 422);
                if (! ProviderCatalog::requiresConnection($kind)) {
                    if (! app(PageSpeedCredentials::class)->available()) {
                        throw ValidationException::withMessages(['resource' => __('Page speed is temporarily unavailable. Please try again later.')]);
                    }
                } else {
                    Connection::query()->where('kind', $kind)->findOrFail($draft['connection_id'] ?? null);
                }
                $values = $request->validate(['url' => ['required', 'string', 'max:500'], 'strategy' => ['required', 'in:mobile,desktop']]);
                $config = ProviderCatalog::source($kind, $values, 'UTC');
                unset($draft['discovery_error']);
                $draft['resource'] = ['id' => $config['url'], 'name' => $config['url'], 'domain' => '', 'timezone' => 'UTC', 'strategy' => $config['strategy']];
                $draft['step'] = 'confirm';
            } elseif ($action === 'manual') {
                abort_if(in_array($kind, ['pagespeed', 'paddle', 'stripe'], true), 422);
                $values = $request->validate(['resource_id' => ['required', 'string', 'max:500'], 'timezone' => ['required', 'timezone']]);
                if (in_array($kind, ['feed', 'sitemap'], true)) {
                    try {
                        $values['resource_id'] = ContentUrl::normalize($values['resource_id']);
                    } catch (ConnectorException $exception) {
                        throw ValidationException::withMessages(['resource_id' => __($exception->getMessage())]);
                    }
                    try {
                        app(ConnectorRegistry::class)->content($kind)->checkAddress($values['resource_id']);
                    } catch (ProviderRequestLimit) {
                        // The site answered but asks for fewer requests: the import tries again by itself.
                    } catch (SitemapTooLarge) {
                        throw ValidationException::withMessages(['resource_id' => __(SitemapTooLarge::MESSAGE)]);
                    } catch (ConnectorException) {
                        throw ValidationException::withMessages(['resource_id' => self::unreadableAddress($kind)]);
                    }
                }
                if (in_array($kind, ProviderCatalog::FOLLOWER_PROVIDERS, true)) {
                    $values['resource_id'] = ProviderCatalog::socialAccount($kind, $values['resource_id'], 'resource_id');
                }
                if ($kind === 'posthog') {
                    try {
                        $values['resource_id'] = PostHogClient::projectId(trim($values['resource_id']));
                    } catch (ConnectorException $exception) {
                        throw ValidationException::withMessages(['resource_id' => __($exception->getMessage())]);
                    }
                }
                $draft['resource'] = ['id' => $values['resource_id'], 'name' => $values['resource_id'], 'domain' => '', 'timezone' => ProviderCatalog::usesSiteTimezone($kind) ? $values['timezone'] : ProviderCatalog::all()[$kind]['default_timezone']];
                $this->rejectAddedResource($draft);
                $draft = $this->deploymentEnvironments($request, $draft);
                $draft['step'] = 'confirm';
            } elseif ($action === 'back') {
                $draft['step'] = $request->input('step') === 'account' && ProviderCatalog::requiresConnection($kind) ? 'account' : 'resources';
            } elseif ($action === 'finish') {
                if (! isset($draft['resource'])) {
                    return redirect()->route('metribay.sources.create', app(WorkspaceContext::class)->current()->slug);
                }
                if (ProviderCatalog::revenue($kind)) {
                    $request->validate(['share_revenue' => ['accepted']]);
                }
                if (($draft['resource']['timezone'] ?? '') === '') {
                    // Listed PrestaShop shops do not report their timezone; the person adding the source enters it.
                    $draft['resource']['timezone'] = $request->validate(['timezone' => ['required', 'timezone']])['timezone'];
                }
                $values = $request->validate(['label' => ['nullable', 'string', 'max:120'], 'days' => ['required', 'integer', 'min:1', 'max:'.(ProviderCatalog::historyWindow($kind)['max'] ?? AbstractConnector::MAX_WINDOW_DAYS)], 'environments' => ['nullable', 'string', 'max:3000'], 'convert_to_events' => ['sometimes', 'boolean'],
                    'track' => [Rule::requiredIf($kind === 'posthog'), 'nullable', 'in:usage,event'], 'event' => ['nullable', 'required_if:track,event', 'string', 'max:500']]);
                $field = ProjectResources::field($kind);
                $event = $kind === 'posthog' && ($values['track'] ?? null) === 'event' ? ['event' => (string) $values['event']] : [];
                $environments = ProviderCatalog::hasDeploymentEnvironments($kind) ? ProviderCatalog::environments((string) ($values['environments'] ?? '')) : [];
                $preference = $request->exists('convert_to_events') && ProviderCatalog::convertsValuesToEvents($kind) ? ['convert_to_events' => $request->boolean('convert_to_events')] : [];
                $config = ProviderCatalog::source($kind, [$field => $draft['resource']['id']] + ($kind === 'pagespeed' ? ['strategy' => $draft['resource']['strategy']] : []) + (ProviderCatalog::historyWindow($kind) === null ? [] : [($kind === 'wporg' ? 'limit' : 'days') => $values['days']]) + ($environments !== [] ? ['environments' => $environments] : []) + $preference + $event, $draft['resource']['timezone']);
                if (! ProviderCatalog::requiresConnection($kind) && ! ProviderCatalog::connectionOptional($kind)) {
                    if ($kind === 'pagespeed' && ! app(PageSpeedCredentials::class)->available()) {
                        throw ValidationException::withMessages(['resource' => __('Page speed is temporarily unavailable. Please try again later.')]);
                    }
                    unset($draft['connection_id']);
                }
                if (ProviderCatalog::requiresConnection($kind) || (ProviderCatalog::connectionOptional($kind) && isset($draft['connection_id']))) {
                    $connection = Connection::query()->where('kind', $kind)->findOrFail($draft['connection_id'] ?? null);
                    if ($kind === 'github') {
                        try {
                            app(ConnectorRegistry::class)->github()->checkRepository($draft['resource']['id'], app(ConnectionCredentials::class)->resolve($connection), CarbonImmutable::now('UTC'));
                        } catch (GitHubRepositoryUnavailable) {
                            $draft['github_repository_unavailable'] = true;
                            $request->session()->put($key, $draft);

                            return redirect()->route('metribay.sources.create', app(WorkspaceContext::class)->current()->slug)->withInput($values);
                        } catch (ProviderRequestLimit $exception) {
                            throw ValidationException::withMessages(['connection_id' => $exception->getMessage()]);
                        } catch (\Throwable) {
                            throw ValidationException::withMessages(['connection_id' => __('The provider could not confirm access. Check the resource, the connected account and provider permissions.')]);
                        }
                    }
                }
                $source = app(SourceSetupPersistence::class)->persist(fn (): Source => DB::transaction(function () use ($values, $draft, $kind, $config): Source {
                    $project = Project::query()->where('archived', false)->lockForUpdate()->findOrFail($draft['project_id']);
                    $hash = ProviderCatalog::identityHash($kind, $config, $draft['resource']['timezone']);
                    if (($kind !== 'pagespeed' && ProjectResources::contains($project->id, $kind, ProjectResources::resource($kind, $config)))
                        || Source::query()->where('project_id', $project->id)->where('identity_hash', $hash)->exists()) {
                        throw ValidationException::withMessages(['resource' => $this->alreadyAdded($project->id, $kind, ProjectResources::resource($kind, $config))]);
                    }

                    return Source::create(['project_id' => $project->id, 'kind' => $kind, 'label' => ($values['label'] ?? '') ?: mb_substr(ProviderCatalog::all()[$kind]['label'].' · '.$draft['resource']['name'].(isset($config['event']) ? ' · '.$config['event'] : ''), 0, 120), 'connection_id' => $draft['connection_id'] ?? null, 'reporting_timezone' => $draft['resource']['timezone'], 'config' => $config, 'identity_hash' => $hash]);
                }));
                CollectSource::dispatch(app(WorkspaceContext::class)->id(), $source->id, true)->afterCommit();
                $request->session()->forget($key);

                return redirect()->route('metribay.projects.show', ['workspace' => app(WorkspaceContext::class)->current()->slug, 'project' => $source->project_id])->with('status', __('Data source added. Your first import is queued; this page updates automatically.'));
            } else {
                abort(422);
            }
        }
        if (in_array($action, ['account', 'resource', 'manual', 'back'], true)) {
            unset($draft['github_repository_unavailable']);
        }
        $draft['expires'] = time() + 3600;
        $request->session()->put($key, $draft);

        return redirect()->route('metribay.sources.create', app(WorkspaceContext::class)->current()->slug);
    }

    /**
     * The session's setup can be gone while its page is still open: another Metribay page opened in another tab ends it.
     * Every setup form names its project and provider, so the step being submitted can continue: choosing a provider
     * needs only the project, and saving an account only the project and provider. Later steps depend on choices the
     * session no longer has, and start again instead.
     *
     * @param  array<string, mixed>  $draft
     * @return array<string, mixed>
     */
    private function recover(Request $request, array $draft, string $action): array
    {
        // A form from another setup tab must not continue this one with its own choices.
        if ($request->filled('setup_project') && isset($draft['project_id']) && $request->integer('setup_project') !== (int) $draft['project_id']) {
            $draft = [];
        } elseif ($request->filled('setup_kind') && isset($draft['kind']) && $request->string('setup_kind')->toString() !== $draft['kind']) {
            $draft = ['project_id' => $draft['project_id']];
        }
        if (! isset($draft['project_id']) && $request->filled('setup_project')) {
            $project = Project::query()->where('archived', false)->find($request->integer('setup_project'));
            if (! $project) {
                return $draft;
            }
            $draft = ['project_id' => $project->id];
        }
        $kind = $request->string('setup_kind')->toString();
        if (isset($draft['project_id']) && ! isset($draft['kind']) && $action === 'account' && array_key_exists($kind, ProviderCatalog::all())
            && (ProviderCatalog::requiresConnection($kind) || ProviderCatalog::connectionOptional($kind))) {
            if (ProviderCatalog::revenue($kind)) {
                $this->authorize($request, 'manage_access');
            }
            $draft['kind'] = $kind;
            $draft['step'] = 'account';
        }

        return $draft;
    }

    /** Starts the setup again for the form's project, or ends it when that project is gone. Never a bare error page. */
    private function restart(Request $request): RedirectResponse
    {
        $request->session()->forget($this->key($request));
        $slug = app(WorkspaceContext::class)->current()->slug;
        $project = $request->filled('setup_project') ? Project::query()->where('archived', false)->find($request->integer('setup_project')) : null;
        if (! $project) {
            return redirect()->route('metribay.dashboard', $slug)->with('status', __('Data source setup ended. Open a project and choose Add data source to start again.'));
        }

        return redirect()->route('metribay.sources.create', ['workspace' => $slug, 'project' => $project->id])
            ->with('status', __('Another Metribay page was opened during setup, so it started again. Choose the provider again.'));
    }

    /** @param array<string, mixed> $draft */
    private function rejectAddedResource(array $draft): void
    {
        if (! ProjectResources::once($draft['kind'])) {
            return;
        }
        if (ProjectResources::contains((int) $draft['project_id'], $draft['kind'], (string) $draft['resource']['id'])) {
            throw ValidationException::withMessages(['resource' => $this->alreadyAdded((int) $draft['project_id'], $draft['kind'], (string) $draft['resource']['id'])]);
        }
    }

    /** Why a resource cannot be added again; a source paused without its account needs an account, not a copy. */
    private function alreadyAdded(int $projectId, string $kind, string $resourceId): string
    {
        return isset(ProjectResources::pausedWithoutAccount($projectId, $kind)[ProjectResources::key($kind, $resourceId)])
            ? __('This data source is already in this project and is paused without a connected account. Choose an account for it under Manage data source in the project settings.')
            : __('This data source is already in this project.');
    }

    /**
     * Lists the repository's deployment environments to suggest which deployments become events.
     * Optional: failures only explain why no suggestions are shown.
     *
     * @param  array<string, mixed>  $draft
     * @return array<string, mixed>
     */
    private function deploymentEnvironments(Request $request, array $draft): array
    {
        unset($draft['environments'], $draft['environments_error']);
        $connection = Connection::query()->where('kind', $draft['kind'])->find($draft['connection_id'] ?? null);
        if (! ProviderCatalog::hasDeploymentEnvironments($draft['kind']) || ! $connection
            || ! app(WorkspaceAccess::class)->allows($request->user(), app(WorkspaceContext::class)->current(), 'manage_connections')) {
            return $draft;
        }
        try {
            $draft['environments'] = app(ConnectorRegistry::class)->environments($draft['kind'])->environments((string) $draft['resource']['id'], app(ConnectionCredentials::class)->resolve($connection), CarbonImmutable::now('UTC'));
        } catch (DeploymentAccess|ProviderRequestLimit $exception) {
            $draft['environments_error'] = __($exception->getMessage());
        } catch (\Throwable) {
            $draft['environments_error'] = self::environmentsUnavailable($draft['kind']);
        }

        return $draft;
    }

    public static function environmentsUnavailable(string $kind): string
    {
        return $kind === 'azure_devops' ? __('Azure DevOps could not list environments. Check the connected account, then try again.')
            : __('GitHub could not list deployments. Check the connected account, then try again.');
    }

    private static function unreadableAddress(string $kind): string
    {
        return $kind === 'sitemap'
            ? __('Metribay could not read a sitemap at this address. Check that it opens in your browser and lists your pages as XML. Many sites use /sitemap.xml.')
            : __('Metribay could not read a feed at this address. Check that it opens in your browser and is an RSS or Atom feed, not a web page. Many sites use /feed.');
    }

    /** Billing keys have no manual entry, so a failed listing always points back to the key. */
    private static function revenueKeyHint(string $kind): ?string
    {
        return match ($kind) {
            'paddle' => __('Use a valid Paddle API key with only Metrics (Read).'),
            'stripe' => __('Use a restricted Stripe key with only Balance (Read) and Subscriptions (Read).'),
            default => null,
        };
    }
}
