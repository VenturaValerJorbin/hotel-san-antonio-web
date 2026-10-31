<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Producto extends Model
{
    protected $table = 'producto';
    protected $guarded = ['id'];
    
    public function categoria() { return $this->belongsTo(CategoriaProducto::class, 'categoria_id'); }
}
