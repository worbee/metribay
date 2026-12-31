<?php

namespace Metribay\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Metribay\Core\Models\Concerns\BelongsToWorkspace;

class ImprovementScan extends Model
{
    use BelongsToWorkspace;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['requested_at' => 'immutable_datetime', 'completed_at' => 'immutable_datetime', 'results' => 'array', 'pages_checked' => 'integer', 'pages_total' => 'integer'];
    }
}
