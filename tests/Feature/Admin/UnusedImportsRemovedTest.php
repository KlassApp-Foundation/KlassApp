<?php

namespace Tests\Feature\Admin;

use App\Http\Middleware\MustBePrivilege;
use App\Http\Middleware\MustBeSchoolAdmin;
use App\Http\Middleware\VerifyCsrfToken;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** The old promotion file import and the unused question import are gone; promotion goes through StudentPromotionService. */
class UnusedImportsRemovedTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_old_promotion_import_route_is_gone(): void
    {
        $this->withoutMiddleware([VerifyCsrfToken::class, MustBePrivilege::class, MustBeSchoolAdmin::class]);
        DB::table('usergroups')->insert(['id' => 3, 'name' => 'schooladmin', 'created_at' => now(), 'updated_at' => now()]);
        $school = School::create(['name' => 'Cleanup School', 'slug' => 'cleanup-school', 'email' => 'cleanup@example.test', 'phone' => '+256700000071', 'status' => 1]);
        $admin = User::factory()->create(['school_id' => $school->id, 'usergroup_id' => 3, 'status' => 'active']);

        $this->actingAs($admin)->post('/admin/promotion/import')->assertNotFound();

        $uris = collect(Route::getRoutes()->getRoutes())->map(fn ($route) => $route->uri())->all();
        $this->assertNotContains('admin/promotion/import', $uris);
        $this->assertContains('admin/promotion', $uris, 'promotion itself (MarksController@promoteStudents) is still routed');
    }

    public function test_the_unused_import_classes_are_gone(): void
    {
        $this->assertFalse(class_exists(\App\Imports\PromotionImport::class));
        $this->assertFalse(class_exists(\App\Imports\QuestionImport::class));
        $this->assertFalse(class_exists(\App\Http\Requests\PromotionImportRequest::class));
        $this->assertStringNotContainsString('promotion/import', file_get_contents(config_path('public_demo.php')));
    }

    public function test_the_promotion_form_has_no_step_that_posts_to_the_removed_route(): void
    {
        $form = file_get_contents(resource_path('assets/js/components/promotion/Create.vue'));
        $this->assertStringNotContainsString('promotion/import', $form);
        $this->assertStringNotContainsString('promotion_file', $form);

        foreach (glob(public_path('build/assets/*.js')) as $bundle) {
            $this->assertStringNotContainsString('/admin/promotion/import', file_get_contents($bundle), basename($bundle).' is built from the current form');
        }
    }
}
