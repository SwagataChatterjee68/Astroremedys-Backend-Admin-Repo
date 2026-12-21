<?php

namespace App\Models\UserModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductSubCategory extends Model
{
    use HasFactory;
    
    protected $table = 'product_sub_categories';
    
    protected $fillable = [
        'productCategoryId',
        'name',
        'displayOrder',
        'categoryImage',
        'isActive',
        'isDelete',
        'createdBy',
        'modifiedBy'
    ];

    public function category()
    {
        return $this->belongsTo(ProductCategory::class, 'productCategoryId', 'id');
    }
}
