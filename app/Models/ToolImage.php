<?php

namespace App\Models;

use Database\Factories\ToolImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['path', 'name'])]
class ToolImage extends Model
{
    /** @use HasFactory<ToolImageFactory> */
    use HasFactory;

    public const int MAX_PER_TOOL = 6;

    /**
     * @return BelongsTo<Tool, $this>
     */
    public function tool(): BelongsTo
    {
        return $this->belongsTo(Tool::class);
    }
}
