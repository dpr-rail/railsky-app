<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Immutable published version of the price sheet.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class InfPriceSheetVersion extends Model
{
    protected $table = 'inf_price_sheet_versions';

    protected $fillable = [
        'title',
        'valid_from',
        'published_at',
        'content_json',
        'rendered_html',
        'published_by_id',
        'reservail_sheet_id',
    ];

    protected $casts = [
        'valid_from' => 'date',
        'published_at' => 'datetime',
        'content_json' => 'array',
    ];

    protected static function booted(): void
    {
        // Published versions are immutable, except for bookkeeping of the Reservail sync.
        static::updating(function (self $version) {
            if ($version->isDirty(array_diff(array_keys($version->getAttributes()), ['reservail_sheet_id', 'updated_at']))) {
                throw new \LogicException('Published price sheet versions are immutable.');
            }
        });
    }
}
