<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CategoriaProducto extends Model
{
    protected $table = 'categoria_producto';
    protected $guarded = ['id'];
    public $timestamps = false;

    
}
