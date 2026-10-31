<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Parametro extends Model
{
    protected $table = 'parametro';
    protected $guarded = ['id'];
    public $timestamps = false;
protected $primaryKey = 'clave';
    public $incrementing = false;
    protected $keyType = 'string';

    
}
