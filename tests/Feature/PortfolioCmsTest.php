<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Media;
use App\Models\Menu;
use App\Models\Project;
use App\Models\PublishedTemplate;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortfolioCmsTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Sup3rSecretPass';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function admin(): User
    {
        $u = new User(['username' => 'Admin', 'email' => 'admin@example.test', 'password' => Hash::make(self::PASSWORD)]);
        $u->is_admin = true;
        $u->save();
        return $u;
    }

    private function adminToken(): string
    {
        $this->admin();
        return $this->postJson('/api/admin/auth/login', ['email' => 'admin@example.test', 'password' => self::PASSWORD])
            ->assertOk()->json('data.token');
    }

    private function asAdmin(): static
    {
        return $this->withToken($this->adminToken());
    }

    // ---------------------------------------------------------------- auth
    public function test_admin_can_login_and_access_admin_api(): void
    {
        $token = $this->adminToken();
        $this->withToken($token)->getJson('/api/admin/auth/me')->assertOk()->assertJsonPath('data.email', 'admin@example.test');
        $this->withToken($token)->getJson('/api/admin/dashboard')->assertOk()->assertJsonStructure(['data' => ['counts', 'live_template']]);
    }

    public function test_wrong_password_and_non_admin_are_rejected_with_same_message(): void
    {
        $this->admin();
        $this->postJson('/api/admin/auth/login', ['email' => 'admin@example.test', 'password' => 'nope'])
            ->assertStatus(401)->assertJsonPath('message', 'Invalid credentials.');

        User::create(['username' => 'visitor', 'email' => 'v@example.test', 'password' => Hash::make(self::PASSWORD)]);
        $this->postJson('/api/admin/auth/login', ['email' => 'v@example.test', 'password' => self::PASSWORD])
            ->assertStatus(401)->assertJsonPath('message', 'Invalid credentials.');
    }

    public function test_non_admin_token_cannot_use_admin_api(): void
    {
        $user = User::create(['username' => 'todo', 'email' => 't@example.test', 'password' => Hash::make(self::PASSWORD)]);
        $token = $user->createToken('x')->plainTextToken;
        $this->withToken($token)->getJson('/api/admin/dashboard')->assertStatus(403);
        $this->withToken($token)->postJson('/api/admin/projects', ['name' => 'Hack'])->assertStatus(403);
    }

    public function test_guests_cannot_reach_admin_endpoints(): void
    {
        $this->getJson('/api/admin/dashboard')->assertStatus(401);
        $this->putJson('/api/admin/templates/dark-developer/draft', ['config' => []])->assertStatus(401);
        $this->postJson('/api/admin/templates/dark-developer/publish', ['confirm' => true])->assertStatus(401);
        $this->postJson('/api/admin/media', [])->assertStatus(401);
    }

    public function test_public_registration_is_disabled(): void
    {
        $this->postJson('/api/auth/register', ['username' => 'x', 'email' => 'x@example.test', 'password' => 'secret123'])->assertStatus(403);
        $this->assertDatabaseMissing('users', ['email' => 'x@example.test']);
    }

    public function test_logout_revokes_token(): void
    {
        $token = $this->adminToken();
        $this->withToken($token)->postJson('/api/admin/auth/logout')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/admin/auth/me')->assertStatus(401);
    }

    public function test_remember_me_issues_long_lived_token(): void
    {
        $this->admin();
        $short = $this->postJson('/api/admin/auth/login', ['email' => 'admin@example.test', 'password' => self::PASSWORD])->json('data.expires_at');
        $long = $this->postJson('/api/admin/auth/login', ['email' => 'admin@example.test', 'password' => self::PASSWORD, 'remember' => true])->json('data.expires_at');
        $this->assertTrue(strtotime($long) - strtotime($short) > 20 * 86400);
    }

    public function test_forgot_and_reset_password_flow(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $this->postJson('/api/admin/auth/forgot-password', ['email' => $admin->email])->assertOk();
        $this->postJson('/api/admin/auth/forgot-password', ['email' => 'unknown@example.test'])->assertOk();

        $token = null;
        Notification::assertSentTo($admin, \App\Notifications\AdminResetPassword::class, function ($n) use (&$token) {
            $token = $n->token;
            return true;
        });

        $this->postJson('/api/admin/auth/reset-password', [
            'token' => $token, 'email' => $admin->email, 'password' => 'N3wPassword!x', 'password_confirmation' => 'N3wPassword!x',
        ])->assertOk();
        $this->postJson('/api/admin/auth/login', ['email' => $admin->email, 'password' => 'N3wPassword!x'])->assertOk();
    }

    public function test_login_is_rate_limited(): void
    {
        $this->admin();
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/admin/auth/login', ['email' => 'admin@example.test', 'password' => 'bad'])->assertStatus(401);
        }
        $this->postJson('/api/admin/auth/login', ['email' => 'admin@example.test', 'password' => 'bad'])->assertStatus(429);
    }

    // ------------------------------------------------------------ templates
    public function test_template_gallery_lists_all_six_templates(): void
    {
        $data = $this->asAdmin()->getJson('/api/admin/templates')->assertOk()->json('data');
        $keys = collect($data['templates'])->pluck('key')->all();
        foreach (['modern-minimal', 'developer-portfolio', 'creative-studio', 'corporate-professional', 'dark-developer', 'personal-brand'] as $k) {
            $this->assertContains($k, $keys);
        }
        $this->assertSame('developer-portfolio', $data['live']['key']);
    }

    public function test_draft_is_not_public_until_published_and_rollback_restores_previous(): void
    {
        $token = $this->adminToken();
        $draft = $this->withToken($token)->getJson('/api/admin/templates/dark-developer/draft')->json('data.config');
        $draft['colors']['primary'] = '#ff0055';
        $draft['sections'][0]['visible'] = false;

        $this->withToken($token)->putJson('/api/admin/templates/dark-developer/draft', ['config' => $draft])->assertOk();

        // Public still on the original template.
        $this->getJson('/api/public/site')->assertJsonPath('data.template.key', 'developer-portfolio');

        // Publishing requires confirmation.
        $this->withToken($token)->postJson('/api/admin/templates/dark-developer/publish', [])->assertStatus(422);
        $this->withToken($token)->postJson('/api/admin/templates/dark-developer/publish', ['confirm' => true])->assertOk();

        $site = $this->getJson('/api/public/site')->json('data');
        $this->assertSame('dark-developer', $site['template']['key']);
        $this->assertSame('#ff0055', $site['template']['config']['colors']['primary']);
        $this->assertFalse($site['template']['config']['sections'][0]['visible']);
        // Content untouched by template switch.
        $this->assertCount(4, $site['content']['projects']);
        $this->assertNotEmpty($site['menus']);

        $this->withToken($token)->postJson('/api/admin/templates/rollback', ['confirm' => true])->assertOk();
        $this->getJson('/api/public/site')->assertJsonPath('data.template.key', 'developer-portfolio');
        $this->assertSame(1, PublishedTemplate::where('is_current', true)->count());
        $this->assertSame(4, Project::count());
    }

    public function test_invalid_template_config_is_rejected_and_reset_restores_defaults(): void
    {
        $token = $this->adminToken();
        $this->withToken($token)->putJson('/api/admin/templates/creative-studio/draft', ['config' => ['colors' => ['primary' => 'red; background:url(x)']]])
            ->assertStatus(422)->assertJsonValidationErrors(['config.colors.primary']);
        $this->withToken($token)->putJson('/api/admin/templates/creative-studio/draft', ['config' => ['branding' => ['logoUrl' => 'javascript:alert(1)']]])
            ->assertStatus(422);

        $this->withToken($token)->putJson('/api/admin/templates/creative-studio/draft', ['config' => ['radius' => 2]])->assertOk();
        $reset = $this->withToken($token)->postJson('/api/admin/templates/creative-studio/reset')->json('data.config');
        $this->assertSame(config('portfolio.templates.creative-studio.defaults.radius'), $reset['radius']);
    }

    // ---------------------------------------------------------------- menus
    public function test_menu_crud_and_circular_parent_prevention(): void
    {
        $token = $this->adminToken();
        $parent = $this->withToken($token)->postJson('/api/admin/menus', ['menu_name' => 'Work', 'link_type' => 'dropdown'])->assertCreated()->json('data');
        $child = $this->withToken($token)->postJson('/api/admin/menus', ['menu_name' => 'Payroll', 'link_type' => 'normal', 'route' => '/projects/payroll-system', 'parent_id' => $parent['id']])->assertCreated()->json('data');

        // Parent cannot be moved under its own child.
        $this->withToken($token)->putJson("/api/admin/menus/{$parent['id']}", ['menu_name' => 'Work', 'link_type' => 'dropdown', 'parent_id' => $child['id']])
            ->assertStatus(422)->assertJsonValidationErrors('parent_id');
        // Self-parent
        $this->withToken($token)->putJson("/api/admin/menus/{$parent['id']}", ['menu_name' => 'Work', 'link_type' => 'dropdown', 'parent_id' => $parent['id']])
            ->assertStatus(422);
        // Batch reorder that creates a cycle
        $this->withToken($token)->postJson('/api/admin/menus/reorder', ['items' => [
            ['id' => $parent['id'], 'parent_id' => $child['id'], 'sort_order' => 1],
        ]])->assertStatus(422);

        // External link requires a valid URL
        $this->withToken($token)->postJson('/api/admin/menus', ['menu_name' => 'GitHub', 'link_type' => 'external', 'url' => 'javascript:alert(1)'])->assertStatus(422);

        // Content page gets a slug + route and is publicly readable
        $page = $this->withToken($token)->postJson('/api/admin/menus', ['menu_name' => 'Now', 'link_type' => 'content_page', 'description' => 'What I am doing now'])->json('data');
        $this->assertSame('/page/now', $page['route']);
        $this->getJson('/api/public/pages/now')->assertOk()->assertJsonPath('data.description', 'What I am doing now');

        // Hidden parent hides children publicly
        $this->withToken($token)->putJson("/api/admin/menus/{$parent['id']}", ['menu_name' => 'Work', 'link_type' => 'dropdown', 'record_status' => 0])->assertOk();
        $names = collect($this->getJson('/api/public/site')->json('data.menus'))->pluck('menu_name');
        $this->assertNotContains('Work', $names);

        // Delete re-parents children
        $this->withToken($token)->deleteJson("/api/admin/menus/{$parent['id']}")->assertOk();
        $this->assertNull(Menu::find($child['id'])->parent_id);
    }

    // ---------------------------------------------------------------- media
    public function test_media_upload_replace_delete_and_validation(): void
    {
        Storage::fake('public');
        $token = $this->adminToken();

        $up = $this->withToken($token)->post('/api/admin/media', ['file' => UploadedFile::fake()->image('logo.png', 1200, 800), 'category' => 'clients'], ['Accept' => 'application/json'])
            ->assertCreated()->json('data');
        Storage::disk('public')->assertExists($up['path']);
        Storage::disk('public')->assertExists($up['thumbnail_path']);
        $this->assertStringContainsString('/storage/media/clients/', $up['url']);

        // Non-image rejected
        $this->withToken($token)->post('/api/admin/media', ['file' => UploadedFile::fake()->create('evil.php', 10, 'application/x-php')], ['Accept' => 'application/json'])->assertStatus(422);
        // GIF not allowed
        $this->withToken($token)->post('/api/admin/media', ['file' => UploadedFile::fake()->image('a.gif')], ['Accept' => 'application/json'])->assertStatus(422);

        $rep = $this->withToken($token)->post("/api/admin/media/{$up['id']}/replace", ['file' => UploadedFile::fake()->image('new.jpg', 300, 300)], ['Accept' => 'application/json'])->assertOk()->json('data');
        Storage::disk('public')->assertMissing($up['path']);
        Storage::disk('public')->assertExists($rep['path']);

        $this->withToken($token)->deleteJson("/api/admin/media/{$up['id']}")->assertOk();
        Storage::disk('public')->assertMissing($rep['path']);
        $this->assertSame(0, Media::count());
    }

    // ---------------------------------------------------- clients & projects
    public function test_client_and_project_crud_and_public_project_route(): void
    {
        $token = $this->adminToken();
        $client = $this->withToken($token)->postJson('/api/admin/clients', ['name' => 'Acme Corp', 'website_url' => 'https://acme.test', 'is_published' => true])->assertCreated()->json('data');
        $this->assertSame('acme-corp', $client['slug']);

        $this->withToken($token)->postJson('/api/admin/projects', ['name' => 'Bad', 'project_url' => 'ftp://x'])->assertStatus(422);

        $project = $this->withToken($token)->postJson('/api/admin/projects', [
            'name' => 'POS System', 'slug' => 'pos-system', 'client_id' => $client['id'], 'category' => 'Web',
            'technologies' => ['Angular', 'Laravel'], 'project_url' => 'https://pos.example.test', 'is_published' => false,
            'images' => [['path' => 'media/gallery/a.jpg', 'caption' => 'Dashboard'], ['path' => 'media/gallery/b.jpg']],
        ])->assertCreated()->json('data');
        $this->assertCount(2, $project['images']);

        // Unpublished => 404 publicly
        $this->getJson('/api/public/projects/pos-system')->assertStatus(404);

        $this->withToken($token)->putJson("/api/admin/projects/{$project['id']}", ['name' => 'POS System', 'is_published' => true])->assertOk();
        $this->getJson('/api/public/projects/pos-system')->assertOk()
            ->assertJsonPath('data.client.name', 'Acme Corp')
            ->assertJsonPath('data.images.0.caption', 'Dashboard');
        $this->getJson('/api/public/projects/payroll-system')->assertOk()->assertJsonPath('data.name', 'Customize Payroll System');

        // Duplicate slug rejected
        $this->withToken($token)->postJson('/api/admin/projects', ['name' => 'Another', 'slug' => 'pos-system'])->assertStatus(422);

        $this->withToken($token)->deleteJson("/api/admin/clients/{$client['id']}")->assertOk();
        $this->assertNull(Project::where('slug', 'pos-system')->first()->client_id);
    }

    // -------------------------------------------------------------- AskPeds
    public function test_askpeds_answers_from_knowledge_and_reflects_updates(): void
    {
        $sid = 'test-session-1234567890';
        $this->postJson('/api/public/askpeds/chat', ['message' => 'How can I contact Pedro?', 'session_id' => $sid])
            ->assertOk()->assertJsonPath('data.intent', 'contact')->assertJsonPath('data.answered', true);

        $this->postJson('/api/public/askpeds/chat', ['message' => 'What is the capital of France?', 'session_id' => $sid])
            ->assertOk()->assertJsonPath('data.answered', false);

        // Admin adds knowledge -> answered next time
        $token = $this->adminToken();
        $this->withToken($token)->postJson('/api/admin/ai-knowledge', [
            'question' => 'Does Pedro do UI design?', 'answer' => 'Yes, Pedro designs clean UIs.', 'keywords' => ['ui design', 'design', 'ui'],
        ])->assertCreated();
        $this->postJson('/api/public/askpeds/chat', ['message' => 'does he do ui design', 'session_id' => $sid])
            ->assertOk()->assertJsonPath('data.reply', 'Yes, Pedro designs clean UIs.');

        // Placeholders resolve live content
        $reply = $this->postJson('/api/public/askpeds/chat', ['message' => 'what projects has pedro worked on', 'session_id' => $sid])->json('data.reply');
        $this->assertStringContainsString('Nexsuz', $reply);

        $this->withToken($token)->getJson('/api/admin/askpeds/analytics')->assertOk()->assertJsonPath('data.questions', 4);

        $this->postJson('/api/public/askpeds/chat', ['message' => 'hi', 'session_id' => 'bad id!'])->assertStatus(422);
    }

    // -------------------------------------------------------------- contact
    public function test_contact_form_validation_honeypot_and_admin_management(): void
    {
        $this->postJson('/api/public/contact', ['name' => 'A', 'email' => 'nope', 'message' => 'short'])->assertStatus(422);
        $this->postJson('/api/public/contact', ['name' => 'Bot', 'email' => 'b@example.test', 'message' => 'Buy cheap stuff now!!', 'website' => 'spam.example'])->assertStatus(422);

        $this->postJson('/api/public/contact', ['name' => 'Jane', 'email' => 'jane@example.test', 'subject' => 'Project', 'message' => 'I would like to build an app.'])->assertCreated();
        $this->assertSame(1, ContactMessage::count());

        $token = $this->adminToken();
        $list = $this->withToken($token)->getJson('/api/admin/messages?search=jane&read=false')->assertOk()->json();
        $this->assertSame(1, $list['meta']['total']);
        $id = $list['data'][0]['id'];
        $this->withToken($token)->getJson("/api/admin/messages/$id")->assertJsonPath('data.is_read', true);
        $this->withToken($token)->patchJson("/api/admin/messages/$id", ['status' => 'replied', 'is_read' => false])->assertJsonPath('data.status', 'replied');
        $this->withToken($token)->patchJson("/api/admin/messages/$id", ['status' => 'bogus'])->assertStatus(422);
        $this->withToken($token)->deleteJson("/api/admin/messages/$id")->assertOk();
        $this->assertSame(0, ContactMessage::count());
    }

    // ------------------------------------------------------------- settings
    public function test_settings_validation_and_public_exposure(): void
    {
        $token = $this->adminToken();
        $this->withToken($token)->putJson('/api/admin/settings/seo', ['canonical_url' => 'not a url'])->assertStatus(422);
        $this->withToken($token)->putJson('/api/admin/settings/seo', ['evil_key' => 'x'])->assertStatus(422);
        $this->withToken($token)->putJson('/api/admin/settings/domain', ['primary_domain' => 'pedroyorpo.dev', 'project_domains' => [['label' => 'Nexsuz', 'url' => 'https://nexsuz.com']]])->assertOk();
        $this->withToken($token)->putJson('/api/admin/settings/general', ['site_name' => 'Peds Portfolio'])->assertOk();
        $this->getJson('/api/public/site')->assertJsonPath('data.settings.site_name', 'Peds Portfolio')
            ->assertJsonPath('data.settings.primary_domain', 'pedroyorpo.dev');
    }

    public function test_partial_update_keeps_existing_slug(): void
    {
        $token = $this->adminToken();
        $project = Project::where('slug', 'payroll-system')->first();
        // Publish toggle sends only required fields — URL must not change to "customize-payroll-system".
        $this->withToken($token)->putJson("/api/admin/projects/{$project->id}", ['name' => $project->name, 'status' => 'completed', 'is_published' => false])->assertOk();
        $this->assertSame('payroll-system', $project->fresh()->slug);
    }

    public function test_public_site_exposes_only_published_content(): void
    {
        Project::where('slug', 'nexsuz')->update(['is_published' => false]);
        $names = collect($this->getJson('/api/public/site')->assertOk()->json('data.content.projects'))->pluck('name');
        $this->assertNotContains('Nexsuz', $names);
        $this->assertContains('Customize Payroll System', $names);
    }
}
