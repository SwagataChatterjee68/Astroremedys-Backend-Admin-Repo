<?php

namespace App\Models\AstrologerModel;


use Illuminate\Database\Eloquent\Model;

class KundliReportPdf extends Model
{
    protected $table = 'kundali_reports';

    protected $fillable = [
        'user_id',
        'astrologer_id',
        'pdf_url',
        'kundali_id'
    ];
}