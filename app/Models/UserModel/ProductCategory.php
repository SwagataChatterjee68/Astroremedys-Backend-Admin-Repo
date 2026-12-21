<?php

namespace App\Models\UserModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductCategory extends Model
{
    use HasFactory;
    protected $table = 'product_categories';
    protected $fillable = [
        'name',
        'displayOrder',
        'categoryImage',
        'createdBy',
        'modifiedBy'
    ];

    public function subCategories()
    {
        return $this->hasMany(ProductSubCategory::class, 'productCategoryId', 'id');
    }
}
