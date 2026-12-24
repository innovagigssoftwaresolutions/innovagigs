<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EducatorKycSubmission;
use Illuminate\Support\Facades\Storage;

/**
 * Streams private KYC identity documents from the local disk.
 * Restricted strictly to the primary administrator.
 */
class KycDocumentController extends Controller
{
    public function show(EducatorKycSubmission $submission, string $type)
    {
        $user = auth()->user();
        abort_unless($user && $user->isAdmin() && $user->isPrimaryAdmin() && ! $user->isSuspended(), 403);

        $path = match ($type) {
            'id' => $submission->id_document_path,
            'supporting' => $submission->supporting_document_path,
            default => null,
        };

        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
