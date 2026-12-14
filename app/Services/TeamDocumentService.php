<?php

namespace App\Services;

use App\Models\TeamDocument;
use App\Support\AdminAccess;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class TeamDocumentService
{
    public function authorize(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isOwner() && $user->is_active
            && $user->can(AdminAccess::MANAGE_SITE_SETTINGS_PERMISSION)
            && (int) session('admin_session_version', -1) === (int) $user->session_version, 403);
    }

    public function preview(TeamDocument $document): string
    {
        $this->authorize();
        abort_unless($document->status === 'draft', 404);
        $this->validate($document);

        return $this->render($document, $this->snapshot($document), true);
    }

    public function issue(TeamDocument $document): void
    {
        $this->authorize();
        $path = null;
        try {
            DB::transaction(function () use ($document, &$path): void {
                $locked = TeamDocument::whereKey($document->id)->lockForUpdate()->firstOrFail();
                if ($locked->status !== 'draft') {
                    throw ValidationException::withMessages(['status' => __('team.invalid_transition')]);
                }
                $this->validate($locked);
                $snapshot = $this->snapshot($locked);
                $bytes = $this->render($locked, $snapshot, false);
                $path = 'team/documents/'.$locked->token.'.pdf';
                if (! Storage::disk('local')->put($path, $bytes)) {
                    throw new \RuntimeException('Could not store the document.');
                }
                $locked->forceFill([
                    'snapshot' => $snapshot, 'status' => 'issued', 'issued_by' => auth()->id(),
                    'issued_at' => now(), 'pdf_path' => $path,
                ])->save();
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }
    }

    public function revoke(TeamDocument $document, string $reason): void
    {
        $this->authorize();
        Validator::make(['reason' => $reason], ['reason' => 'required|string|max:255'])->validate();
        DB::transaction(function () use ($document, $reason): void {
            $locked = TeamDocument::whereKey($document->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'issued') {
                throw ValidationException::withMessages(['status' => __('team.invalid_transition')]);
            }
            $locked->forceFill(['status' => 'revoked', 'revoked_at' => now(), 'revocation_reason' => $reason])->save();
        });
    }

    private function validate(TeamDocument $document): void
    {
        $member = $document->member;
        if ($member && ! $member->getRawOriginal('employee_number')) {
            throw ValidationException::withMessages(['joined_at' => __('team.join_date_required')]);
        }
        if (! $member || $member->trashed() || ! $member->is_active || ! $member->designation?->is_active) {
            throw ValidationException::withMessages(['team_member_id' => __('team.member_unavailable')]);
        }
        Validator::make($document->getAttributes(), [
            'type' => ['required', Rule::in(['id_card', 'noc'])],
            'locale' => ['required', Rule::in(['bn', 'en'])],
            'signatory' => 'required|string|max:120',
            'signatory_designation' => 'required|string|max:120',
            'expires_at' => 'nullable|date|after_or_equal:today',
            'recipient' => 'required_if:type,noc|nullable|string|max:200',
            'purpose' => 'required_if:type,noc|nullable|string|max:200',
            'statement' => 'required_if:type,noc|nullable|string|max:6000',
            'period_from' => 'nullable|date|required_with:period_to',
            'period_to' => 'nullable|date|required_with:period_from|after_or_equal:period_from',
        ])->validate();
        $this->image($document->signature_path, 'team/signatures/', true);
        $this->image($document->seal_path, 'team/seals/');
        if ($document->type === 'id_card') {
            $this->image($member->photo, 'team/photos/', true);
        }
    }

    public function image(?string $path, string $prefix, bool $required = false): ?string
    {
        if (! $path && ! $required) {
            return null;
        }
        $disk = Storage::disk('local');
        if (! $path || ! str_starts_with($path, $prefix) || str_contains($path, '..')
            || ! $disk->exists($path) || $disk->size($path) > 3 * 1024 * 1024) {
            throw ValidationException::withMessages(['image' => __('team.missing_image')]);
        }
        $bytes = $disk->get($path);
        $info = @getimagesizefromstring($bytes);
        if (! $info || ! in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'])) {
            throw ValidationException::withMessages(['image' => __('team.missing_image')]);
        }

        return 'data:'.$info['mime'].';base64,'.base64_encode($bytes);
    }

    private function snapshot(TeamDocument $document): array
    {
        $member = $document->member->load('designation', 'additionalDesignations');
        $snapshot = [
            'employee_number' => $member->employee_number, 'name' => $member->name, 'name_bn' => $member->name_bn,
            'designation' => $member->designation->name, 'designation_bn' => $member->designation->name_bn,
            'joined_at' => $member->joined_at?->format('Y-m-d'),
            'photo' => $document->type === 'id_card' ? $this->image($member->photo, 'team/photos/', true) : null,
            'signature' => $this->image($document->signature_path, 'team/signatures/', true),
            'seal' => $this->image($document->seal_path, 'team/seals/'),
            'issue_date' => now()->format('Y-m-d'),
            'about_url' => rtrim(config('app.url'), '/').'/about#member-'.$member->employee_number,
            'verify_url' => rtrim(config('app.url'), '/').'/verify/team/'.$document->token,
        ];

        if ($document->type === 'noc') {
            $snapshot['letterhead'] = app(NocLetterheadService::class)->snapshot();
            $snapshot['logo'] = 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('images/asian-health-connect-logo.png')));
        }

        return $snapshot;
    }

    public function qr(string $url): string
    {
        return (new PngWriter)->write(new QrCode(data: $url, size: 320, margin: 24))->getDataUri();
    }

    private function render(TeamDocument $document, array $snapshot, bool $draft): string
    {
        $originalLocale = app()->getLocale();
        app()->setLocale($document->locale);
        try {
            $letterhead = $snapshot['letterhead'] ?? ['website' => config('app.url'), 'phones' => [], 'emails' => [], 'offices' => []];
            $officeTextLength = collect($letterhead['offices'])->sum(fn ($office) => mb_strlen(implode(' ', array_filter($office))));
            $compactOffices = count($letterhead['offices']) <= 3 && $officeTextLength <= 650;
            $footerMargin = $compactOffices && count($letterhead['offices']) ? 60 : 32;
            $pdf = new Mpdf([
                'mode' => 'utf-8', 'format' => $document->type === 'id_card' ? [54, 85.6] : 'A4',
                'margin_left' => $document->type === 'id_card' ? 4 : 18,
                'margin_right' => $document->type === 'id_card' ? 4 : 18,
                'margin_top' => $document->type === 'id_card' ? 3 : 47,
                'margin_bottom' => $document->type === 'id_card' ? 3 : $footerMargin,
                'margin_header' => 12,
                'margin_footer' => 10,
                'setAutoTopMargin' => $document->type === 'noc' ? 'stretch' : false,
                'setAutoBottomMargin' => $document->type === 'noc' ? 'stretch' : false,
                'autoMarginPadding' => 5,
                'default_font' => $document->locale === 'bn' ? 'bengali' : 'freeserif',
                'fontdata' => array_merge((new FontVariables)->getDefaults()['fontdata'], [
                    // FreeSerif's regular face includes Bengali shaping; its bold face does not.
                    'bengali' => ['R' => 'FreeSerif.ttf', 'B' => 'FreeSerif.ttf', 'useOTL' => 0xFF],
                ]),
                'tempDir' => storage_path('framework/cache/team-pdf'),
            ]);
            $pdf->SetTitle($document->number);
            $pdf->SetAuthor('Asian Health Connect');
            $pdf->imageVars['logo'] = isset($snapshot['logo'])
                ? base64_decode(explode(',', $snapshot['logo'], 2)[1])
                : file_get_contents(public_path('images/asian-health-connect-logo.png'));
            $pdf->imageVars['qr'] = base64_decode(explode(',', $this->qr($snapshot['about_url']), 2)[1]);
            $pdf->imageVars['verifyQr'] = base64_decode(explode(',', $this->qr($snapshot['verify_url']), 2)[1]);
            foreach (['photo', 'signature', 'seal'] as $image) {
                if ($snapshot[$image]) {
                    $pdf->imageVars[$image] = base64_decode(explode(',', $snapshot[$image], 2)[1]);
                    $snapshot[$image] = 'var:'.$image;
                }
            }
            if ($document->type === 'noc') {
                $letterheadData = [
                    'document' => $document, 'letterhead' => $letterhead, 'compactOffices' => $compactOffices, 'draft' => $draft,
                    'font' => $document->locale === 'bn' ? 'bengali' : 'freeserif',
                    'suffix' => $document->locale === 'bn' ? '_bn' : '',
                ];
                $pdf->SetHTMLHeader(view('team.pdf.noc-header', $letterheadData)->render());
                $pdf->SetHTMLFooter(view('team.pdf.noc-footer', $letterheadData)->render());
            }
            $pdf->WriteHTML(view('team.pdf.'.$document->type, [
                'document' => $document, 'snapshot' => $snapshot, 'draft' => $draft,
                'qr' => 'var:qr',
                'verifyQr' => 'var:verifyQr',
                'logo' => 'var:logo',
                'letterhead' => $letterhead, 'compactOffices' => $compactOffices,
                'suffix' => $document->locale === 'bn' ? '_bn' : '',
            ])->render());

            return $pdf->Output('', Destination::STRING_RETURN);
        } finally {
            app()->setLocale($originalLocale);
        }
    }
}
