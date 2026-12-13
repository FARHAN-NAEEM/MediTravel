<?php

namespace App\Http\Controllers;

use App\Models\TeamDocument;
use App\Services\TeamDocumentService;
use Illuminate\Support\Facades\Storage;

class TeamDocumentController extends Controller
{
    public function preview(TeamDocument $document, TeamDocumentService $service)
    {
        return response($service->preview($document))->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="draft-'.$document->number.'.pdf"')
            ->header('Cache-Control', 'private, no-store');
    }

    public function download(TeamDocument $document, TeamDocumentService $service)
    {
        $service->authorize();
        abort_unless($document->status === 'issued' && $document->pdf_path
            && str_starts_with($document->pdf_path, 'team/documents/')
            && ! str_contains($document->pdf_path, '..')
            && Storage::disk('local')->exists($document->pdf_path), 404);

        return Storage::disk('local')->download($document->pdf_path, $document->number.'.pdf',
            ['Cache-Control' => 'private, no-store', 'Content-Type' => 'application/pdf']);
    }
}
