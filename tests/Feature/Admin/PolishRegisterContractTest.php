<?php

namespace Tests\Feature\Admin;

use Tests\TestCase;

class PolishRegisterContractTest extends TestCase
{



    public function test_K113_profile_tabs_are_underlined_44px_and_do_not_wrap(): void
    {
        $blade = file_get_contents(resource_path('views/components/person-profile.blade.php'));

        $this->assertStringContainsString('person-profile-tabs" aria-label="Profile" style="display:flex;flex-wrap:nowrap;', $blade);
        $this->assertStringContainsString('min-height:44px', $blade);
        $this->assertStringContainsString('border-bottom:2px solid', $blade);
        $this->assertStringNotContainsString('border-radius:999px;text-decoration:none;font-size:14px', $blade);
    }

    public function test_A15_people_search_is_44px_tall(): void
    {
        $css = file_get_contents(public_path('css/people-list.css'));

        $this->assertStringContainsString('.people-search input.ds-form-input { width: 100%; height: 44px; min-height: 44px;', $css);
    }

    public function test_K111_drawer_header_has_close_icon_and_no_logo(): void
    {
        $admin = file_get_contents(resource_path('views/layouts/admin/sidebar.blade.php'));
        $this->assertStringNotContainsString('images/klassapp-horizontal-dark.svg', $admin);
        $this->assertStringContainsString('aria-label="Close menu"', $admin);
        $this->assertStringContainsString('✕', $admin);
        $this->assertStringNotContainsString('>Close</button>', $admin);

        $role = file_get_contents(resource_path('views/layouts/partials/role-sidebar.blade.php'));
        $this->assertStringNotContainsString('images/klassapp-horizontal-dark.svg', $role);
        $this->assertStringContainsString('aria-label="Close menu"', $role);
        $this->assertStringContainsString('✕', $role);
    }
}
