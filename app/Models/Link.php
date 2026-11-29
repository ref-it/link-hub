<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'page',
    'link',
    'order',
    'title',
    'description',
    'symbol',
    'group',
    'permissions',
])]
#[Table(name: 'links')]
class Link extends Model {}
