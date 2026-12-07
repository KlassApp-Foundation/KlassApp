<?php

namespace Tests\Feature\Students;

use Tests\TestCase;

/**
 * The learner's KLS number (`users.registration_number`) has one name wherever it is shown:
 * "KLS number" (owner decision, 2026-12-08). School Student ID, LIN and Board Registration
 * Number are different numbers and keep their own names.
 */
class KlsNumberLabelTest extends TestCase
{
    /** Each screen that shows the KLS number, with the label it shows. */
    private const SCREENS = [
        'resources/views/admin/marks/report-templates/formal.blade.php' => '<div class="part-label">KLS number</div>',
        'resources/views/admin/marks/report-templates/warm.blade.php' => '<div class="pill-label">KLS number</div>',
        'resources/views/admin/marks/report-templates/progressive.blade.php' => 'KLS number',
        'resources/views/admin/member/show.blade.php' => 'KLS number: {{ $user->admissionNumber()',
        'resources/views/teacher/student/show.blade.php' => 'KLS number: {{ $user->admissionNumber()',
        'resources/views/admin/library/cards/index.blade.php' => '<strong>KLS number:</strong> {{ $student->registration_number',
        'resources/views/library/cards/index.blade.php' => '<strong>KLS number:</strong> {{ $student->registration_number',
        'resources/views/admin/students/profile.blade.php' => '<dt>KLS number</dt>',
        'resources/views/livewire/superadmin/academics/userprofile-detail.blade.php' => '<p>KLS number</p>',
        'resources/views/livewire/superadmin/academics/userprofile-form.blade.php' => 'tw-form-label">KLS number',
        'resources/views/teacher/attendance/index.blade.php' => '<th class="px-3 py-3">KLS number</th>',
        'resources/assets/js/components/student/Edit.vue' => '                            KLS number',
        'resources/assets/js/components/student/profile/myprofile.vue' => '>KLS number :',
        'resources/assets/js/components/export/Student.vue' => '>KLS number</label',
        'resources/assets/js/components/student/Filter.vue' => 'placeholder="KLS number"',
    ];

    /** Names the KLS number used to go by. */
    private const OLD_NAMES = ['KLS ID', 'Admission No', 'Admission Number', 'Registration Number', 'Reg No', 'Student number', 'Student ID'];

    public function test_every_screen_that_shows_the_kls_number_calls_it_kls_number(): void
    {
        foreach (self::SCREENS as $path => $label) {
            $this->assertStringContainsString($label, file_get_contents(base_path($path)), $path);
        }
    }

    public function test_no_screen_shows_an_old_name_for_the_kls_number(): void
    {
        $found = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path(), \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if (! preg_match('/\.(blade\.php|vue)$/', $file->getFilename())) {
                continue;
            }
            $text = file_get_contents($file->getPathname());
            foreach (self::OLD_NAMES as $old) {
                // "School Student ID", "Board Registration Number" and "UNEB Reg No." are other numbers.
                if (preg_match('/(?<![A-Za-z] )(?<!UNEB )\b'.preg_quote($old, '/').'\b/', $text)) {
                    $found[] = str_replace(base_path().'/', '', $file->getPathname()).': '.$old;
                }
            }
        }

        $this->assertSame([], $found);
    }

    public function test_validation_messages_name_the_kls_number(): void
    {
        foreach (['UserProfileAddRequest', 'UserProfileUpdateRequest'] as $class) {
            $messages = (new ('App\\Http\\Requests\\'.$class))->messages();
            $this->assertSame('KLS number is required', $messages['registration_number.required'], $class);
        }
    }
}
