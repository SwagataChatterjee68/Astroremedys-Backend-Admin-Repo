<?php

namespace App\Models\AdminModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    use HasFactory;

    /** Banner type shown only on the website's shop page. "Astroshop" banners show there and in the customer app. */
    public const WEBSITE_SHOP = 'Website Shop';

    protected $table = 'banners';
    protected $fillable = [
        'bannerImage',
        'fromDate',
        'toDate',
        'bannerTypeId',
        'createdBy',
        'modifiedBy'
    ];
}
