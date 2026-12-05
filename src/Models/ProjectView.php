<?php

namespace Metribay\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Metribay\Core\Models\Concerns\BelongsToWorkspace;

/** A saved project view: a name for a mix of chart groups, shared with everyone who can open the project. */
class ProjectView extends Model
{
    use BelongsToWorkspace;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['groups' => 'array', 'position' => 'integer'];
    }
}
