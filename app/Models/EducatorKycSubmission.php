<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EducatorKycSubmission extends Model
{
    protected $table = 'educator_kyc_submissions';

    protected $fillable = [
        'creator_id', 'provider', 'provider_account_id', 'status', 'legal_name', 'country', 'date_of_birth', 'address',
        'id_type', 'id_document_number', 'id_document_path', 'supporting_document_path',
        'review_note', 'rejection_reason', 'reviewed_by', 'submitted_at', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function creator()
    {
        return $this->belongsTo(Creators::class, 'creator_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
