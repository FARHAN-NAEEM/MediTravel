<?php

namespace App\Http\Controllers;

use App\Models\TeamAboutSetting;
use App\Models\TeamDocument;
use App\Models\TeamMember;
use App\Support\AdminAccess;
use Illuminate\Support\Facades\Storage;

class TeamController extends Controller
{
    public function index()
    {
        $members = TeamMember::published()->with(['designation', 'additionalDesignations'])
            ->get()->sortBy(fn ($m) => sprintf('%010d-%010d-%010d', $m->designation->sort_order, $m->sort_order, $m->id));

        return view('team.about', [
            'settings' => TeamAboutSetting::find(1),
            'groups' => $members->groupBy(fn ($m) => $m->designation->section),
        ]);
    }

    public function photo(TeamMember $member)
    {
        $owner = auth()->user();
        $canPreview = $owner && $owner->isOwner() && $owner->is_active
            && $owner->can(AdminAccess::MANAGE_SITE_SETTINGS_PERMISSION)
            && (int) session('admin_session_version', -1) === (int) $owner->session_version;
        abort_unless($canPreview || TeamMember::published()->whereKey($member->id)->exists(), 404);
        abort_unless($member->photo && str_starts_with($member->photo, 'team/photos/')
            && ! str_contains($member->photo, '..') && Storage::disk('local')->exists($member->photo), 404);

        return Storage::disk('local')->response($member->photo, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function verify(string $token)
    {
        $document = TeamDocument::where('token', $token)->whereIn('status', ['issued', 'revoked'])->firstOrFail();

        return response()->view('team.verify', compact('document'))->header('Cache-Control', 'no-store')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
