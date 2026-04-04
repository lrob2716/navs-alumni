<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Strand extends Model {
    protected $table = 'strands';

    protected $fillable = [
        'code', 'name', 'graduates', 'icon'
    ];
}