<?php

namespace App\Models;

use App\Concerns\Auditable;
use Database\Factories\TeachingCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A staff-managed category used to group weekly teachings.
 *
 * @property int $id
 * @property string $name
 */
#[Fillable(['name'])]
class TeachingCategory extends Model
{
    /** @use HasFactory<TeachingCategoryFactory> */
    use Auditable, HasFactory;
}
