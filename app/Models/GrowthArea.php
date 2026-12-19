<?php

namespace App\Models;

use Database\Factories\GrowthAreaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A configurable growth area tracked for members (e.g. Scripture, Prayer).
 */
#[Fillable(['name', 'slug', 'description', 'sort_order'])]
class GrowthArea extends Model
{
    /** @use HasFactory<GrowthAreaFactory> */
    use HasFactory;

    /**
     * Records captured against this growth area.
     *
     * @return HasMany<GrowthRecord, $this>
     */
    public function records(): HasMany
    {
        return $this->hasMany(GrowthRecord::class);
    }
}
