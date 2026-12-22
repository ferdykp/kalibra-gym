<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExerciseImage extends Model
{
    protected $guarded = [];

    public function url(): ?string
    {
        return $this->path ? '/storage/'.$this->path : null;
    }
}
