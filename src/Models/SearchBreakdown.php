<?php

namespace Metribay\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Metribay\Core\Models\Concerns\BelongsToWorkspace;

/**
 * One page, country or device of a Search Console or Bing data source for one reporting window (7, 30 or 90 days, or
 * the window before it). Rows of a dimension are replaced whenever it is read.
 */
class SearchBreakdown extends Model
{
    use BelongsToWorkspace;

    public $timestamps = false;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['days' => 'integer', 'previous' => 'boolean', 'clicks' => 'float', 'impressions' => 'float', 'position' => 'float', 'is_partial' => 'boolean',
            'start_date' => 'immutable_date', 'end_date' => 'immutable_date', 'collected_at' => 'immutable_datetime'];
    }
}
