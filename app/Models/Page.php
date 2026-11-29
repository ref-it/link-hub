<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Mews\Purifier\Facades\Purifier;

#[Fillable([
    'title',
    'description',
    'groups',
    'public',
])]
#[Table(name: 'pages')]
class Page extends Model
{
    /**
     * Sanitise the description before it is stored.
     *
     * @return Attribute<string|null, string|null>
     */
    protected function description(): Attribute
    {
        return Attribute::make(set: function (?string $value): array {
            return ['description' => $value === null || $value === ''
                ? $value
                : Purifier::clean($value)];
        });
    }
}
