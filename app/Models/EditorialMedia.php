<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class EditorialMedia extends Model
{
    use HasUuids;

    protected $table = 'editorial_media';

    protected $fillable = ['path', 'name', 'alt', 'credit', 'mime', 'size'];
}
