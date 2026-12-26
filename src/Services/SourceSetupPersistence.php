<?php

declare(strict_types=1);

namespace Metribay\Core\Services;

use Closure;
use Metribay\Core\Models\Project;
use Metribay\Core\Models\Source;

class SourceSetupPersistence
{
    /** @param Closure(): Source $create */
    public function persist(Closure $create): Source
    {
        return $create();
    }

    /**
     * A new project together with its first data sources.
     *
     * @param  Closure(): Project  $create
     */
    public function persistProject(Closure $create): Project
    {
        return $create();
    }
}
