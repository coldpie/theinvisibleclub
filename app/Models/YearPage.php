<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * The parts of a year's page that are not entries: the header image and text above the
 * month index (intro), anything after the last month (outro), and the legend's "^^" link.
 */
#[Fillable(['year', 'intro', 'outro', 'legend_link'])]
class YearPage extends Model
{
    protected $primaryKey = 'year';

    public $incrementing = false;
}
