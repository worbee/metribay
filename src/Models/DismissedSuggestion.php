<?php

namespace Metribay\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Metribay\Core\Models\Concerns\BelongsToWorkspace;

/** A suggestion an editor answered with "Not now" on a project's index card. Shared with the workspace. */
class DismissedSuggestion extends Model
{
    use BelongsToWorkspace;

    protected $guarded = [];
}
