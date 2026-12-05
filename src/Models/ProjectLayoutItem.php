<?php

namespace Metribay\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Metribay\Core\Models\Concerns\BelongsToWorkspace;

/**
 * One change to a project page's suggested layout: a chart group's position ("group"), or a chart's position, size or
 * visibility ("chart", keyed by metric). Shared with the workspace; see ProjectLayout::arrange().
 */
class ProjectLayoutItem extends Model
{
    use BelongsToWorkspace;

    protected $table = 'project_layouts';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['position' => 'integer', 'hidden' => 'boolean'];
    }
}
