<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Routing\EncodedParameter;
use Illuminate\Support\Carbon;

/**
 * @property int|null $id
 * @property string $name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Task> $tasks
 */
class Project extends Model
{
    protected $fillable = ['name'];

    public function getNameForRoute(): EncodedParameter
    {
        return new EncodedParameter(rawurlencode($this->name));
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }
}
