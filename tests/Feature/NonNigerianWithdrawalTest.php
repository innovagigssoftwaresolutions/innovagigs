<?php

use App\Models\Creators;
use App\Models\EducatorKycSubmission;
use App\Services\WithdrawalService;

it('blocks NGN withdrawals when approved identity confirms a non-Nigerian country', function () {
    $creator = Creators::create([
        'name' => 'International Educator',
        'email' => 'international.educator@example.com',
        'meta' => ['country' => 'US'],
    ]);

    EducatorKycSubmission::create([
        'creator_id' => $creator->id,
        'status' => 'approved',
        'legal_name' => 'International Educator',
        'country' => 'US',
        'id_document_path' => 'private/test-document',
        'submitted_at' => now(),
        'reviewed_at' => now(),
    ]);

    expect(fn () => app(WithdrawalService::class)->request($creator->id, 1, 'NGN', '100.00'))
        ->toThrow(RuntimeException::class, 'Non-Nigerian educators can withdraw in USD only.');
});
