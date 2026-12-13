<?php

namespace Tests\Feature;

use App\Filament\Resources\TeamDocumentResource\Pages\ManageRecords as ManageDocuments;
use App\Filament\Resources\TeamMemberResource\Pages\ManageRecords as ManageMembers;
use App\Models\TeamAboutSetting;
use App\Models\TeamDesignation;
use App\Models\TeamDocument;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\TeamDocumentService;
use App\Support\AdminAccess;
use Database\Seeders\TeamManagementSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use setasign\Fpdi\PdfParser\PdfParser;
use setasign\Fpdi\PdfParser\StreamReader;
use setasign\Fpdi\PdfReader\PdfReader;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TeamManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(TeamManagementSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_about_is_bilingual_ordered_and_hides_unpublished_inactive_and_archived_profiles(): void
    {
        foreach (TeamDesignation::orderByDesc('sort_order')->get() as $designation) {
            $this->member(['name' => 'Member '.$designation->id, 'name_bn' => 'সদস্য '.$designation->id, 'team_designation_id' => $designation->id]);
        }
        $hidden = $this->member(['name' => 'Private member', 'name_bn' => 'গোপন সদস্য', 'is_published' => false]);
        $inactive = $this->member(['name' => 'Inactive member', 'name_bn' => 'নিষ্ক্রিয় সদস্য', 'is_active' => false]);
        $archived = $this->member(['name' => 'Archived member', 'name_bn' => 'আর্কাইভ সদস্য']);
        $archived->delete();
        foreach (['bn', 'en'] as $locale) {
            $this->from('/about')->get('/language/'.$locale)->assertRedirect('/about');
            $response = $this->get('/about')->assertOk();
            $response->assertSeeInOrder(array_map(fn ($id) => ($locale === 'bn' ? 'সদস্য ' : 'Member ').$id, [1, 2, 3, 4, 5]));
            $response->assertDontSee($hidden->localized('name'))->assertDontSee($inactive->localized('name'))->assertDontSee($archived->localized('name'));
            $response->assertSee($locale === 'bn' ? 'আমাদের সম্পর্কে' : 'About Us');
            if ($output = getenv('TEAM_QA_OUTPUT')) {
                File::ensureDirectoryExists($output);
                $dom = new \DOMDocument;
                @$dom->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
                foreach ($dom->getElementsByTagName('img') as $image) {
                    if (str_contains($image->getAttribute('src'), '/team-photos/')) {
                        $image->setAttribute('src', 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('images/asian-health-connect-logo.png'))));
                    }
                }
                file_put_contents($output.'/about-'.$locale.'.html', $dom->saveHTML());
            }
        }
        $this->get($hidden->photoUrl())->assertNotFound();
        TeamDesignation::find(2)->update(['is_active' => false]);
        $this->get('/about')->assertDontSee('Member 2');
    }

    public function test_member_ids_survive_archive_and_restore_and_defaults_do_not_overwrite_edits(): void
    {
        $member = $this->member();
        $number = $member->employee_number;
        $member->delete();
        $next = $this->member();
        $this->assertNotSame($number, $next->employee_number);
        $member->restore();
        $this->assertSame($number, $member->employee_number);
        TeamDesignation::find(1)->update(['name' => 'Board Chair']);
        TeamAboutSetting::find(1)->update(['intro_bn' => 'নিজস্ব পরিচিতি']);
        $this->seed(TeamManagementSeeder::class);
        $this->assertDatabaseCount('team_designations', 5);
        $this->assertSame('নিজস্ব পরিচিতি', TeamAboutSetting::find(1)->intro_bn);
        $this->expectException(ValidationException::class);
        $member->designation->delete();
    }

    public function test_only_owner_can_manage_members_or_access_document_files(): void
    {
        $document = $this->document();
        foreach (['team-members', 'team-designations', 'team-about-settings', 'team-documents'] as $path) {
            $this->get('/admin/'.$path)->assertRedirect('/admin/login');
        }
        $this->get(route('team.documents.preview', $document))->assertForbidden();
        $this->get(route('team.documents.download', $document))->assertForbidden();
        $this->signIn(false);
        foreach (['team-members', 'team-designations', 'team-about-settings', 'team-documents'] as $path) {
            $this->get('/admin/'.$path)->assertForbidden();
        }
        $this->get(route('team.documents.preview', $document))->assertForbidden();
    }

    public function test_owner_can_create_edit_archive_and_restore_member_with_private_photo(): void
    {
        $this->signIn();
        Livewire::test(ManageMembers::class)->callAction('create', data: [
            'name' => 'Sample Member', 'name_bn' => 'নমুনা সদস্য', 'team_designation_id' => 1,
            'photo' => UploadedFile::fake()->image('portrait.png', 640, 640),
            'summary' => 'Sample introduction.', 'summary_bn' => 'নমুনা পরিচিতি।',
            'is_active' => true, 'is_published' => true, 'sort_order' => 0,
            'additionalDesignations' => [2],
            'joined_at' => '2026-01-01',
        ])->assertHasNoActionErrors();
        $member = TeamMember::firstOrFail();
        Storage::disk('local')->assertExists($member->photo);
        $this->assertSame(1, $member->additionalDesignations()->count());
        Livewire::test(ManageMembers::class)->callTableAction('edit', $member, data: ['name_bn' => 'পরিবর্তিত নাম'])->assertHasNoTableActionErrors();
        $this->assertSame('পরিবর্তিত নাম', $member->fresh()->name_bn);
        Livewire::test(ManageMembers::class)->callTableAction('delete', $member)->assertHasNoTableActionErrors();
        $this->assertSoftDeleted($member);
        Livewire::test(ManageMembers::class)->filterTable('trashed', true)->callTableAction('restore', $member->fresh())->assertHasNoTableActionErrors();
        $this->assertFalse($member->fresh()->trashed());
    }

    public function test_pdf_generation_in_both_languages_snapshot_privacy_expiry_and_revocation(): void
    {
        $this->signIn();
        config(['app.url' => 'https://asianhealthconnect.com']);
        $service = app(TeamDocumentService::class);
        foreach (['bn', 'en'] as $locale) {
            foreach (['id_card', 'noc'] as $type) {
                $document = $this->document(['locale' => $locale, 'type' => $type]);
                $this->get(route('team.verify', $document->token))->assertNotFound();
                $this->assertStringStartsWith('%PDF-', $service->preview($document));
                $service->issue($document);
                $document->refresh();
                $this->assertSame('issued', $document->status);
                $bytes = Storage::disk('local')->get($document->pdf_path);
                if ($output = getenv('TEAM_QA_OUTPUT')) {
                    File::ensureDirectoryExists($output);
                    file_put_contents($output.'/'.$type.'-'.$locale.'.pdf', $bytes);
                }
                $this->assertStringStartsWith('%PDF-', $bytes);
                $parser = new PdfParser(StreamReader::createByString($bytes));
                $pages = (new PdfReader($parser))->getPageCount();
                $this->assertSame($type === 'id_card' ? 2 : 1, $pages);
                $this->assertSame('https://asianhealthconnect.com/about#member-'.$document->member->employee_number, $document->snapshot['about_url']);
                $hash = hash('sha256', $bytes);
                $originalName = $document->snapshot['name'];
                $document->member->update(['name' => 'Changed after issue']);
                $document->refresh();
                $this->assertSame($originalName, $document->snapshot['name']);
                $this->assertSame($hash, hash('sha256', Storage::disk('local')->get($document->pdf_path)));
                $this->get(route('team.documents.download', $document))->assertOk()->assertHeader('content-type', 'application/pdf');
                $this->withSession(['locale' => 'en'])->get(route('team.verify', $document->token))->assertOk()
                    ->assertSee('Valid')->assertDontSee('PRIVATE PURPOSE')->assertDontSee('PRIVATE STATEMENT')->assertDontSee($document->signature_path);
                $this->travel(3)->days();
                $this->assertSame('expired', $document->fresh()->verificationStatus());
                $this->travelBack();
                $service->revoke($document, 'Replaced document');
                $this->assertSame('revoked', $document->fresh()->verificationStatus());
                $this->get(route('team.documents.download', $document))->assertNotFound();
            }
        }
        $this->assertDatabaseHas('admin_activity_logs', ['action' => 'team_updated']);
    }

    public function test_document_actions_validate_approval_and_reject_reissue_and_stale_sessions(): void
    {
        $owner = $this->signIn();
        $document = $this->document();
        Livewire::test(ManageDocuments::class)->callTableAction('issue', $document)->assertHasNoTableActionErrors();
        $this->assertSame('issued', $document->fresh()->status);
        try {
            app(TeamDocumentService::class)->issue($document);
            $this->fail('Duplicate issue was allowed.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('team_documents', 1);
        }
        $document->refresh();
        try {
            $document->update(['statement' => 'Altered']);
            $this->fail('Issued content was changed.');
        } catch (\LogicException) {
            $this->assertNotSame('Altered', $document->fresh()->statement);
        }
        DB::table('users')->where('id', $owner->id)->increment('session_version');
        $this->actingAs($owner->fresh());
        $this->get(route('team.documents.download', $document))->assertForbidden();
    }

    public function test_inactive_member_and_unsafe_image_paths_cannot_issue(): void
    {
        $this->signIn();
        $document = $this->document();
        $document->member->update(['is_active' => false]);
        try {
            app(TeamDocumentService::class)->issue($document);
            $this->fail('Inactive member allowed.');
        } catch (ValidationException) {
            $this->assertSame('draft', $document->fresh()->status);
        }
        $document->member->update(['is_active' => true]);
        $document->update(['signature_path' => '../.env']);
        $this->expectException(ValidationException::class);
        app(TeamDocumentService::class)->issue($document);
    }

    public function test_member_document_action_creates_draft_and_long_names_fit_cards(): void
    {
        $this->signIn();
        $member = $this->member([
            'name' => 'Mohammad Abdullah Al Mamun Chowdhury',
            'name_bn' => 'মোহাম্মদ আবদুল্লাহ আল মামুন চৌধুরী',
            'team_designation_id' => 2,
        ]);
        Livewire::test(ManageMembers::class)->callTableAction('createDocument', $member, data: [
            'team_member_id' => $member->id, 'type' => 'id_card', 'locale' => 'bn',
            'signatory' => 'Authorized Officer', 'signatory_designation' => 'Chairman',
            'signature_path' => UploadedFile::fake()->image('signature.png', 150, 50),
        ])->assertHasNoTableActionErrors();
        $document = TeamDocument::firstOrFail();
        $this->assertSame('draft', $document->status);
        $this->assertSame($member->id, $document->team_member_id);
        foreach (['bn', 'en'] as $locale) {
            $document->update(['locale' => $locale]);
            $bytes = app(TeamDocumentService::class)->preview($document);
            if ($output = getenv('TEAM_QA_OUTPUT')) {
                File::ensureDirectoryExists($output);
                file_put_contents($output.'/long-name-'.$locale.'.pdf', $bytes);
            }
            $parser = new PdfParser(StreamReader::createByString($bytes));
            $this->assertSame(2, (new PdfReader($parser))->getPageCount());
        }
    }

    public function test_yearly_numbers_are_permanent_and_old_about_anchors_remain(): void
    {
        $first = $this->member(['joined_at' => '2025-12-31']);
        $second = $this->member(['joined_at' => '2026-01-01']);
        $this->assertSame('AHC-2025-001', $first->employee_number);
        $this->assertSame('AHC-2026-001', $second->employee_number);
        $second->update(['joined_at' => '2024-01-01']);
        $this->assertSame('AHC-2026-001', $second->fresh()->employee_number);
        $second->delete();
        $third = $this->member(['joined_at' => '2026-12-31']);
        $this->assertSame('AHC-2026-002', $third->employee_number);
        DB::table('team_number_sequences')->where('year', 2026)->update(['last_number' => 999]);
        $this->assertSame('AHC-2026-1000', $this->member()->employee_number);
        $this->get('/about')->assertSee('id="member-'.$first->legacy_employee_number.'"', false)
            ->assertSee('id="member-'.$first->employee_number.'"', false);
        $this->expectException(\LogicException::class);
        $first->forceFill(['employee_number' => 'AHC-2025-999'])->save();
    }

    public function test_number_migration_preserves_issued_history_and_handles_missing_join_dates(): void
    {
        $this->signIn();
        $document = $this->document();
        $service = app(TeamDocumentService::class);
        $service->issue($document);
        $document->refresh();
        $snapshot = $document->snapshot;
        $token = $document->token;
        $bytes = Storage::disk('local')->get($document->pdf_path);
        $draft = $this->document();
        $unknown = $this->member(['joined_at' => null]);
        $migration = require database_path('migrations/2026_12_14_000001_add_persistent_team_numbers.php');
        $migration->down();
        $migration->up();
        $document->refresh();
        $this->assertSame('AHC-ID_CARD-'.str_pad((string) $document->id, 7, '0', STR_PAD_LEFT), $document->number);
        $this->assertSame($snapshot, $document->snapshot);
        $this->assertSame($token, $document->token);
        $this->assertSame($bytes, Storage::disk('local')->get($document->pdf_path));
        $this->get(route('team.verify', $token))->assertOk();
        $this->assertMatchesRegularExpression('/^ID-[A-Z]{4}-[0-9]{6}$/', $draft->fresh()->number);
        $unknown->refresh();
        $this->assertNull($unknown->getRawOriginal('employee_number'));
        $unknown->update(['joined_at' => '2023-05-10']);
        $this->assertSame('AHC-2023-001', $unknown->fresh()->employee_number);
    }

    public function test_document_numbers_are_random_stable_and_match_document_type(): void
    {
        $a = $this->document();
        $b = $this->document();
        $this->assertMatchesRegularExpression('/^ID-[A-Z]{4}-[0-9]{6}$/', $a->number);
        $this->assertNotSame($a->number, $b->number);
        $number = $a->number;
        $a->update(['signatory' => 'Changed signer']);
        $this->assertSame($number, $a->fresh()->number);
        $a->update(['type' => 'noc']);
        $this->assertMatchesRegularExpression('/^NOC-[A-Z]{4}-[0-9]{6}$/', $a->fresh()->number);
        $template = file_get_contents(resource_path('views/team/pdf/id_card.blade.php'));
        $this->assertStringNotContainsString('<a href=', $template);
        $this->assertStringContainsString('$verifyQr', $template);
    }

    private function member(array $attributes = []): TeamMember
    {
        $path = UploadedFile::fake()->image('portrait.png', 320, 320)->store('team/photos', 'local');

        return TeamMember::create(array_merge([
            'name' => 'Sample Member', 'name_bn' => 'নমুনা সদস্য', 'team_designation_id' => 1,
            'joined_at' => '2026-01-01',
            'photo' => $path, 'summary' => 'Sample introduction.', 'summary_bn' => 'নমুনা পরিচিতি।',
            'biography' => 'A longer introduction.', 'biography_bn' => 'বিস্তারিত পরিচিতি।',
            'is_active' => true, 'is_published' => true,
        ], $attributes));
    }

    private function document(array $attributes = []): TeamDocument
    {
        return TeamDocument::create(array_merge([
            'team_member_id' => $this->member()->id, 'type' => 'id_card', 'locale' => 'en',
            'expires_at' => today()->addDays(2), 'signatory' => 'Sample Signer', 'signatory_designation' => 'Chairman',
            'signature_path' => UploadedFile::fake()->image('signature.png', 150, 50)->store('team/signatures', 'local'),
            'recipient' => 'Recipient', 'purpose' => 'PRIVATE PURPOSE', 'statement' => 'PRIVATE STATEMENT',
        ], $attributes));
    }

    private function signIn(bool $isOwner = true): User
    {
        $role = Role::findOrCreate($isOwner ? AdminAccess::OWNER_ROLE : AdminAccess::USER_ADMIN_ROLE);
        $role->syncPermissions([Permission::findOrCreate(AdminAccess::PANEL_PERMISSION), Permission::findOrCreate(AdminAccess::MANAGE_SITE_SETTINGS_PERMISSION)]);
        $user = User::create(['name' => 'Team Test Admin', 'email' => 'team-admin@example.test', 'password' => 'Test-Password-2026!']);
        DB::table('users')->where('id', $user->id)->update(['is_owner' => $isOwner]);
        $user->refresh()->assignRole($role);
        $this->actingAs($user)->withSession(['admin_session_version' => $user->session_version]);

        return $user;
    }
}
