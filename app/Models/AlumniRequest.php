<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class AlumniRequest extends Model {
    protected $fillable = ['alumni_id','name','email','status'];
}