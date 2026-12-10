<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportVote extends Model
{
    use HasFactory;

    public const SOURCE_PUBLIC_VOTING = 'public_voting';

    public const SOURCE_DUPLICATE_SUPPORT = 'duplicate_support';

    protected $fillable = [
        'report_id',
        'user_id',
        'voter_identifier',
        'vote',
        'source',
        'comment',
        'photo_path',
        'lat',
        'lng',
    ];

    protected function casts(): array
    {
        return [
            'lat' => 'decimal:8',
            'lng' => 'decimal:8',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
