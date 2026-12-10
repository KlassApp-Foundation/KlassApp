<?php

// use Symfony\Component\Routing\Route;


include ('addon.php');


Route::get( '/dashboard', 'DashboardController@index' )->name( 'dashboard' );

// Wave 3 — manual onboarding wizard shell (UI layer; persistence via Livewire + existing models)
Route::get('/onboarding/wizard', function () {
    return view('admin.onboarding.wizard');
})->name('admin.onboarding.wizard');
Route::get( '/dashboard/event', 'DashboardController@event' );
Route::get( '/dashboard/structuralList', 'DashboardController@structuralList' );
Route::post( '/dashboard/structuralList', 'DashboardController@showStructuralList' );
Route::get( '/dashboard/unpaidList/{fee_id}', 'DashboardController@unpaidList' );
Route::get( '/dashboard/feeslist/{fee_id}', 'DashboardController@feeslist' );
Route::get( '/dashboard/unpaidfees/{fee_id}', 'DashboardController@show' );
Route::post( '/dashboard/send/reminder/{fee_id}', 'DashboardController@sendReminder' );
Route::get( '/dashboard/tasklist/{task_flag}','DashboardController@list' );
Route::get( '/dashboard/task/count','DashboardController@listCount' );

// WhatsApp
// Class-teacher self-setup: staff link, approvals and per-class progress.
Route::get('/class-setup', [\App\Http\Controllers\Admin\ClassTeacherSetupController::class, 'index'])->name('admin.class-setup.index');
Route::post('/class-setup/staff-link', [\App\Http\Controllers\Admin\ClassTeacherSetupController::class, 'createStaffLink'])->name('admin.class-setup.staff-link');
Route::post('/class-setup/staff-link/regenerate', [\App\Http\Controllers\Admin\ClassTeacherSetupController::class, 'regenerateStaffLink'])->name('admin.class-setup.staff-link.regenerate');
Route::post('/class-setup/requests/{request}/approve', [\App\Http\Controllers\Admin\ClassTeacherSetupController::class, 'approve'])->name('admin.class-setup.approve');
Route::post('/class-setup/requests/{request}/reject', [\App\Http\Controllers\Admin\ClassTeacherSetupController::class, 'reject'])->name('admin.class-setup.reject');

Route::get( '/whatsapp/phone', 'UserProfileController@phoneLink' )->name( 'whatsapp.phone' );
Route::post( '/whatsapp/phone', 'UserProfileController@linkWhatsApp' );
Route::post( '/whatsapp/phone/code', 'UserProfileController@issueWhatsAppLinkCode' )->name( 'whatsapp.phone.code' );
Route::get( '/whatsapp/phone/status', 'UserProfileController@whatsappLinkStatus' )->name( 'whatsapp.phone.status' );
Route::get( '/whatsapp/dashboard', 'WhatsAppDashboardController@index' )->name( 'whatsapp.dashboard' );
Route::get( '/whatsapp/parents', 'WhatsAppParentController@index' )->name( 'whatsapp.parents' );
Route::post( '/whatsapp/parents/unlink/{id}', 'WhatsAppParentController@unlink' );

// Bulk teacher-subject-class links
Route::get( '/teacher-links', 'TeacherLinkImportController@index' )->name( 'teacher-links.index' );
Route::post( '/teacher-links/import', 'TeacherLinkImportController@import' );
Route::post( '/teacher-links/delete/{id}', 'TeacherLinkImportController@destroy' );

//admission
Route::get(	'/admissionlist','AdmissionController@admissionlist' );
Route::get(	'/admissions','AdmissionController@index' );
Route::get( '/admission/show/{id}', 'AdmissionController@show' );
Route::get( '/admission/edit/{id}', 'AdmissionController@edit' );
Route::post( '/admission/update/{id}', 'AdmissionController@update' );
Route::delete( '/admission/delete/{id}', 'AdmissionController@destroy' );



//navigation drop-down
Route::get('/list/academicyear','NavigationController@list');
Route::post('/academicyear/index','NavigationController@index');

//birthday
Route::get( '/dashboard/birthdayUser', 'BirthdayController@birthdayUser' );
Route::get( '/dashboard/showBirthday', 'BirthdayController@showBirthday' );
Route::get( '/dashboard/birthday', 'BirthdayController@birthday' );
Route::post( '/dashboard/birthday', 'BirthdayController@birthdayMessage' );
Route::get( '/dashboard/birthdayTeacher', 'BirthdayController@birthdayTeacher' );
Route::get( '/dashboard/showBirthdayTeacher', 'BirthdayController@showBirthdayTeacher' );
Route::get( '/dashboard/birthday/teacher', 'BirthdayController@birthdayCreate' );
Route::post( '/dashboard/birthday/teacher', 'BirthdayController@birthdayMessageTeacher' );
Route::get( '/dashboard/showWorkAnniversary', 'BirthdayController@showWorkAnniversary' );
Route::get( '/dashboard/workAnniversary/list', 'BirthdayController@workAnniversary' );
Route::get( '/dashboard/workAnniversary', 'BirthdayController@workAnniversaryCreate' );
Route::post( '/dashboard/workAnniversary', 'BirthdayController@workAnniversaryMessage' );

//school details
// A head teacher may open their own school. Another school's id is not found.
// fullschooladmin also keeps co-admin (usergroup 2) on this gate.
Route::middleware(['fullschooladmin', 'can:full-school-admin'])->group(function () {
Route::get( '/schooldetails', 'SchoolDetailsController@index' );
//Route::get( '/schooldetails/list', 'SchoolDetailsController@list' );
//Route::get( '/schooldetails/create', 'SchoolDetailsController@create' );
//Route::post( '/schooldetails/create/validationStore', 'SchoolDetailsController@validationStore' );
//Route::post( '/schooldetails/create', 'SchoolDetailsController@store' );
Route::get( '/schooldetails/edit/{school_id}', 'SchoolDetailsController@edit' );
Route::get( '/schooldetails/editdetail/{school_id}', 'SchoolDetailsController@editdetail' );

// Stable "School profile" entry point for navigation. Resolves the school from the
// authenticated user, so there is no {school_id} in the URL to tamper with, and it
// keeps a single URL for menus while the destination stays ownership-scoped.
Route::get( '/school-profile', function () {
    abort_unless(auth()->check() && auth()->user()->school_id, 403);

    return redirect('/admin/schooldetails/editdetail/'.auth()->user()->school_id);
})->name('admin.school-profile');
Route::post( '/schooldetails/update/validationUpdate/{school_id}', 'SchoolDetailsController@validationUpdate' );
Route::post( '/schooldetails/update/{school_id}', 'SchoolDetailsController@update' );
});

//academics — Settings child, school admin only. The year switcher
// (/list/academicyear, /academicyear/index) stays on the schooladmin group.
// GET /academics itself is registered again in routes/setting.php, which wins
// and already uses fullschooladmin (404). This group covers the academic URLs
// that file does not replace.
Route::middleware('can:full-school-admin')->group(function () {
	//index
	Route::get( '/academics', 'AcademicYearController@index' );
	Route::get( '/academic/list', 'AcademicYearController@list' );

	//add
	Route::get( '/academic/add/list', 'AcademicYearController@createList' );
	Route::get( '/academic/add', 'AcademicYearController@create' );
	Route::post( '/academic/add', 'AcademicYearController@store' );

	//show
	Route::get( '/academic/show/{id}', 'AcademicYearController@show' );

	//edit
	Route::get( '/academic/edit/list/{id}', 'AcademicYearController@editList' );
	Route::get( '/academic/edit/{id}', 'AcademicYearController@edit' );
	Route::post( '/academic/edit/{id}', 'AcademicYearController@update' );
	Route::post( '/academic/updateStatus', 'AcademicYearController@updateStatus' );

	//delete
	Route::delete( '/academic/delete/{id}', 'AcademicYearController@destroy' );
});

//holidays
	//index
	Route::get( '/holidays/list', 'HolidaysController@list' );
	Route::get( '/holidays', 'HolidaysController@index' );
	//add
	Route::get( '/holiday/add/list', 'HolidaysController@createList' );
	Route::get( '/holiday/add', 'HolidaysController@create' );
	Route::post( '/holiday/add', 'HolidaysController@store' );
	//edit
	Route::get( '/holiday/edit/{id}', 'HolidaysController@edit' );
	Route::post( '/holiday/edit/{id}', 'HolidaysController@update' );
	//delete
	Route::delete( '/holiday/delete/{id}', 'HolidaysController@destroy' );

//standardlinks
	//index
	Route::get( '/standardlinks', 'StandardsLinkController@index' );
	Route::get( '/getStandard', 'StandardsLinkController@getStandard' );
	//add
	Route::get( '/standardLink/list', 'StandardsLinkController@list' );
	Route::get( '/standardLink/add', 'StandardsLinkController@create' );
	Route::post( '/standardLink/add', 'StandardsLinkController@store' );
	//show
	Route::get( '/standardLink/show/{id}', 'StandardsLinkDetailsController@show' );
	// Nav hits /admin/timetable — TimetableSlotController supplies the view vars.
	Route::get( '/timetable', 'TimetableSlotController@index' )->name( 'admin.timetable.index' );
	Route::get( '/standardLink/show/timetable/{id}', 'StandardsLinkDetailsController@showTimetable' );
	Route::get( '/standardLink/show/teachers/{id}', 'StandardsLinkDetailsController@showTeachers' );
	Route::get( '/standardLink/show/students/{id}', 'StandardsLinkDetailsController@showStudents' );
	Route::get( '/standardLink/show/student/attendances/{id}', 'StandardsLinkDetailsController@getStudentAttendance' );
	Route::get( '/standardLink/show/attendances/{id}', 'StandardsLinkDetailsController@getAttendance' );
	Route::post( '/standardLink/show/attendances/{id}', 'StandardsLinkDetailsController@showAttendance' );
	Route::get( '/standardLink/show/events/{id}', 'StandardsLinkDetailsController@showEvents' );
	Route::get( '/standardLink/show/upcomingExams/{id}', 'StandardsLinkDetailsController@showUpcomingExams' );
	Route::get( '/standardLink/show/pastExams/{id}', 'StandardsLinkDetailsController@showPastExams' );
	Route::get( '/standardLink/show/fees/{id}', 'StandardsLinkDetailsController@showFees' );
	Route::get( '/standardLink/show/classwall/{id}', 'StandardsLinkDetailsController@showClassWall' );
	Route::get( '/standardLink/show/comments/{post_id}', 'StandardsLinkDetailsController@showComments' );
	Route::get( '/standardLink/show/conference/{id}', 'StandardsLinkDetailsController@showConference' );
	//edit
	Route::get( '/standardLink/editlist/{id}', 'StandardsLinkController@editList' );
	Route::get( '/standardLink/edit/{id}', 'StandardsLinkController@edit' )->name('admin.standardLink.edit');
	Route::post( '/standardLink/edit/{id}', 'StandardsLinkController@update' );
	Route::post( '/standardLink/updateStatus/{id}', 'StandardsLinkController@updateStatus' );
	//delete
	Route::delete( '/standardLink/delete/{id}', 'StandardsLinkController@destroy' );

//standards
	//add
	Route::post( '/standard/add', 'StandardController@store' );
	Route::get( '/standard/create', 'StandardController@create' );
	Route::post( '/standard/create', 'StandardController@add' );
	Route::get( '/standards', 'StandardController@index' );

//sections
	//add
	// Route::post( '/section/add', 'SectionController@store' )->name("admin.section.store");

// 	Route::post('/classes/add-class', function () {
//     dd('ROUTE HIT');
// });
	// ======= added route for classes/sections@UG ========
	// Classes and streams is hidden from a head teacher. The roster already
	// refuses them; these legacy URLs are the same menu item and were still open.
	Route::middleware('can:full-school-admin')->group(function () {
	Route::post('/classes/add-class', 'SectionController@save' )->name("admin.class.add");
	// Keep the legacy section-management URL available while /classes becomes the read-only roster portal.
	Route::get("/sections", function () {
	    return redirect()->route('admin.classes.index');
	})->name("admin.classes");
	Route::get('/classes', function () {
	    return view('class-roster.index');
	})->name('admin.classes.index');
	Route::get("/classes/create", "SectionController@create")->name("admin.classes.create");
	Route::delete("/classes/delete/{class}", "SectionController@destroy")->name("admin.classes.delete")->can('delete', 'class');
	});
	Route::get("/class-teacher-invite/{section}/create", "ClassTeacherInviteController@create")->name("admin.class-teacher-invite.create");
	Route::post("/class-teacher-invite/{standardLink}/store", "ClassTeacherInviteController@store")->name("admin.class-teacher-invite.store");
	Route::post("/class-teacher-invite/{invite}/resend", "ClassTeacherInviteController@resend")->name("admin.class-teacher-invite.resend");
	Route::get("/class-stream/{section}/create", "ClassStreamController@create")->name("admin.class-stream.create");
	Route::post("/class-stream/{section}/store", "ClassStreamController@store")->name("admin.class-stream.store");
	Route::get('/students/upload-template', 'StudentUploadTemplateController@download')->name('admin.students.upload-template');
	Route::get('/students/import', function () {
	    return view('admin.students.import');
	})->name('admin.students.import');
	Route::get('/class-teachers/upload-template', 'ClassTeacherUploadTemplateController@download')->name('admin.class-teachers.upload-template');
	Route::get('/classes/{section}', function ($section) {
	    return view('class-roster.show', [
	        'sectionId' => (int) $section,
	        'academicYearId' => request()->integer('academic_year_id') ?: null,
	    ]);
	})->whereNumber('section')->middleware('can:full-school-admin')->name('admin.classes.show');
//notes
Route::post( '/getnotes', 'NotesController@index' );
Route::delete( '/notes/delete/{id}', 'NotesController@delete' );
Route::get( '/notes/edit/{id}', 'NotesController@edit' );
Route::get( '/notes', 'NotesController@create' );
Route::post( '/notes', 'NotesController@store' );

//activity_log
Route::get( '/activity', 'ActivityLogController@index' );

Route::get('/toshi-activity', 'ToshiActivityController@index')->name('admin.toshi.activity');

//discipline
	//index
	Route::get( '/disciplines', 'DisciplineController@index' );
	//add
	Route::get( '/discipline/list', 'DisciplineController@list' );
	Route::get( '/discipline/add', 'DisciplineController@create' );
	Route::post( '/discipline/add', 'DisciplineController@store' );
	//show
	Route::get( '/discipline/show/{id}', 'DisciplineController@show' );
	//edit
	Route::get( '/discipline/editlist/{id}', 'DisciplineController@editlist' );
	Route::get( '/discipline/edit/{id}', 'DisciplineController@edit' );
	Route::post( '/discipline/edit/{id}', 'DisciplineController@update' );
	//delete
	Route::delete( '/discipline/delete/{id}', 'DisciplineController@destroy' );
	Route::post( '/discipline/updateStatus/{id}', 'DisciplineController@updateStatus' );


	//Telephone Directory

		//index
		Route::get('/phonenumbers', 'TelephoneDirectoryController@index');

		//add
		Route::get('/phonenumber/list', 'TelephoneDirectoryController@list');
		Route::get('/phonenumber/add', 'TelephoneDirectoryController@create');
		Route::post('/phonenumber/add', 'TelephoneDirectoryController@store');

		//show
		Route::get('/phonenumber/show/{id}','TelephoneDirectoryController@show');

		//edit
		Route::get('/phonenumber/editlist/{id}', 'TelephoneDirectoryController@editlist');
		Route::get('/phonenumber/edit/{id}', 'TelephoneDirectoryController@edit');
		Route::post('/phonenumber/edit/{id}','TelephoneDirectoryController@update');

		//delete
		Route::delete('/phonenumber/delete/{id}','TelephoneDirectoryController@destroy');

//students
	//index
	Route::get( '/students/find', 'StudentController@find' );
	Route::get( '/students', 'StudentController@index' );
	Route::get( '/students/{student}', 'StudentProfileController@show' )->whereNumber('student')->name('admin.students.profile');
	Route::post( '/students/{student}/deactivate', 'StudentProfileController@deactivate' )->whereNumber('student')->name('admin.students.deactivate');
	Route::post( '/students/{student}/resend-setup', 'StudentProfileController@resendSetup' )->whereNumber('student')->name('admin.students.resend-setup');
	Route::post( '/students/{student}/payments', 'StudentProfileController@recordPayment' )->whereNumber('student')->name('admin.students.payments.store');
	Route::post( '/students/{student}/payments/full', 'StudentProfileController@markPaid' )->whereNumber('student')->name('admin.students.payments.full');
	Route::post( '/students/{student}/photo', 'StudentProfileController@uploadPhoto' )->whereNumber('student')->name('admin.students.photo.store');
	Route::delete( '/students/{student}/photo', 'StudentProfileController@removePhoto' )->whereNumber('student')->name('admin.students.photo.destroy');
	Route::post( '/students/{student}/marks', 'StudentProfileController@addMarks' )->whereNumber('student')->name('admin.students.marks.store');
	Route::post( '/students/{student}/attendance', 'StudentProfileController@recordAttendance' )->whereNumber('student')->name('admin.students.attendance.store');
	Route::get( '/students/{student}/progress-report', 'StudentProfileController@progressReport' )->whereNumber('student')->name('admin.students.progress-report');
	Route::get( '/students/blockedstudents', 'StudentController@blockedstudents' );
	//add
	Route::get( '/student/add', 'StudentController@create' );
	Route::get( '/student', 'StudentController@member' );
	Route::post( '/student/add/validationUser', 'StudentController@validationUser' );
	Route::post( '/student/add', 'StudentController@store' );
	//show
	Route::get( '/student/show/details/{name}', 'StudentDetailsController@showDetails' );
	Route::get( '/student/show/relations/{name}', 'StudentDetailsController@showRelations' );
	Route::get( '/student/show/siblings/{name}', 'StudentDetailsController@showSiblings' );
	Route::get( '/student/show/activity/{name}', 'StudentDetailsController@showActivity' );
	Route::get( '/student/show/discipline/{name}', 'StudentDetailsController@showDisciplines' );
	Route::get( '/student/show/attendance/{name}', 'StudentDetailsController@showAttendance' );
	Route::get( '/student/show/libraryactivity/{name}', 'StudentDetailsController@showBookLent' );
	Route::get( '/student/show/{name}', 'StudentDetailsController@redirectToIdProfile' )->name('admin.student.show');
	Route::get( '/student/show/fees/{name}', 'StudentDetailsController@showFees' );
	Route::get( '/student/show/medicalHistory/{name}', 'StudentDetailsController@showMedicalHistory' );
	Route::get( '/student/add/medicalHistory/{name}', 'StudentDetailsController@createMedicalHistory' );
 	Route::post( '/student/add/medicalHistory/{name}', 'StudentDetailsController@addMedicalHistory' );
 	// Health Records (Module 3)
 	Route::get( '/student/health/{userId}', 'StudentHealthController@index' );
 	Route::post( '/student/health/profile/{userId}', 'StudentHealthController@updateProfile' );
 	Route::post( '/student/health/immunizations/{userId}', 'StudentHealthController@storeImmunization' );
 	Route::delete( '/student/health/immunizations/{id}', 'StudentHealthController@destroyImmunization' );
 	Route::post( '/student/health/incidents/{userId}', 'StudentHealthController@storeIncident' );
 	Route::delete( '/student/health/incidents/{id}', 'StudentHealthController@destroyIncident' );
 	//edit
	Route::get( '/student/editStudent/{name}', 'StudentController@editStudent' );
	Route::get( '/student/edit/{name}', 'StudentController@edit' );
	Route::post( '/student/edit/validationUser/{name}', 'StudentController@editValidationUser' );
	Route::post( '/student/edit/{name}', 'StudentController@update' );

	//delete
	Route::delete('/student/delete/{name}','StudentController@destroy');
	//send message
	Route::get( '/sentmessages', 'SendMessageController@index' );
	Route::post( '/student/sendMessageToAll', 'SendMessageController@store' );
	//update status
	Route::post( '/user/updateStatus/{name}', 'UserController@updateStatus' );
	//reset password
	Route::post( '/user/resetPassword/{id}', 'UserController@resetPassword' );
	//email verify
	Route::post( '/user/{id}/verificationcode', 'UserController@emailVerification' );

	Route::get( '/credentials/get/{name}', 'UserProfileController@getCredentials' );
	Route::post( '/credentials/add/{name}', 'UserProfileController@updateCredentials' );

//parent
	//index
	Route::get( '/parent/list', 'ParentController@list' );
	Route::get( '/parents', 'ParentController@index' );
	//delete
	Route::delete('/parent/delete/{name}','ParentController@destroy');
	//add
	Route::get( '/parent/get', 'ParentController@addList' );
	Route::post( '/parent/add/validationParent', 'ParentController@validationParent' );
	Route::get( '/parent/add', 'ParentController@create' );
	Route::post( '/parent/add', 'ParentController@store' );
	//show
	Route::get( '/parent/show/{name}', 'ParentController@show' );
	Route::post( '/parent/show/{name}/deactivate', 'ParentProfileController@deactivate' );
	Route::post( '/parent/show/{name}/reset-password', 'ParentProfileController@resetPassword' );
	Route::post( '/parent/show/{name}/resend-setup', 'ParentProfileController@resendSetup' );
	Route::get( '/parent/show/children/{name}', 'ParentController@showChildren' );
	Route::get( '/parent/show/activity/{name}', 'ParentController@showActivityLog' );
	Route::get( '/parent/show/feedback/{name}', 'ParentController@showFeedbacks' );
	//edit
	Route::get( '/parent/editlist/{name}', 'ParentController@editList' );
	Route::post( '/parent/edit/validationUser/{name}', 'ParentController@editValidationUser' );
	Route::get( '/parent/edit/{name}', 'ParentController@edit' );
	Route::post( '/parent/edit/{name}', 'ParentController@update' );

//teacher
	//index
	Route::get( '/teachers/find', 'TeacherListController@find' );
	Route::get( '/teachers', 'TeacherListController@index' );
	//delete
	Route::delete('/teacher/delete/{name}','TeacherListController@destroy');
	//send message
	Route::post( '/teacher/sendMessageToAll', 'SendMessageController@storeTeacher' );
	//add
	Route::get( '/teacher/add', 'TeacherAddController@create' );
	Route::get( '/teacher', 'TeacherAddController@member' );
	Route::post( '/teacher/add/validationProfile', 'TeacherAddController@validationProfile' );
	Route::post( '/teacher/add/validationAvatar', 'TeacherAddController@validationAvatar' );
	Route::post( '/teacher/add/validationAddress', 'TeacherAddController@validationAddress' );
	Route::post( '/teacher/add/validationQualification', 'TeacherAddController@validationQualification' );
	Route::post( '/teacher/add/validationNote', 'TeacherAddController@validationNote' );
	Route::post( '/teacher/add', 'TeacherAddController@store' );
	//show
	Route::get( '/teacher/show/details/{name}', 'TeacherShowController@showDetails' );
	Route::get( '/teacher/show/timetable/{name}', 'TeacherShowController@showTimetable' );

// Timetable slot management (index lives at /admin/timetable; /slots is a BC alias)
Route::get('/timetable/slots', 'TimetableSlotController@index');
Route::get('/timetable/slots/create', 'TimetableSlotController@create')->name('admin.timetable.create');
Route::post('/timetable/slots', 'TimetableSlotController@store')->name('admin.timetable.store');
Route::get('/timetable/slots/{slot}/edit', 'TimetableSlotController@edit')->name('admin.timetable.edit');
Route::put('/timetable/slots/{slot}', 'TimetableSlotController@update')->name('admin.timetable.update');
Route::delete('/timetable/slots/{slot}', 'TimetableSlotController@destroy')->name('admin.timetable.destroy');

// Teacher's own weekly timetable
Route::get('/teacher/my-timetable', 'TimetableSlotController@teacherWeekly')->name('admin.timetable.teacher');
	Route::get( '/teacher/show/classes/{name}', 'TeacherShowController@showClasses' );
	Route::get( '/teacher/show/classteacher/{name}', 'TeacherShowController@showClassTeacher' );
	Route::get( '/teacher/show/leave/{name}', 'TeacherShowController@showLeaveHistory' );
	Route::get( '/teacher/show/activity/{name}', 'TeacherShowController@showActivity' );
	Route::get( '/teacher/show/logactivity/{name}', 'TeacherShowController@showActivityLog' );
	Route::post( '/teacher/show/{name}/deactivate', 'TeacherProfileController@deactivate' );
	Route::post( '/teacher/show/{name}/resend-setup', 'TeacherProfileController@resendSetup' )->name('admin.teacher.resend-setup');
	Route::get( '/teacher/show/{name}', 'TeacherProfileController@show' );
	//edit
	Route::get( '/teacher/editTeacher/{name}', 'TeacherEditController@editTeacher' );
	Route::get( '/teacher/edit/{name}', 'TeacherEditController@edit' );
	Route::post( '/teacher/edit/validationProfile/{name}', 'TeacherEditController@editValidationProfile' );
	Route::post( '/teacher/edit/validationQualification/{name}', 'TeacherEditController@editValidationQualification' );
	Route::post( '/teacher/edit/validationNote/{name}', 'TeacherEditController@editValidationNote' );
	Route::post( '/teacher/edit/validationAddress/{name}', 'TeacherEditController@editValidationAddress' );
	Route::post( '/teacher/edit/{name}', 'TeacherEditController@update' );
	//export
	Route::get( '/exportTeachers', 'TeacherImportExportController@export' );
	//import
	Route::get( '/import/teacher', 'TeacherImportExportController@importCreate' );
	Route::post( '/importTeachers', 'TeacherImportExportController@import' );
	Route::get( '/downloadformat/teacher', 'TeacherImportExportController@downloadFormat' );

	// ======= Student Promotion @UG
	Route::get("/students/promotions", "StudentPromotionRuleController@index")->name("students.promotion");
	Route::get("/students/promotions/create", "StudentPromotionRuleController@create")->name("students.promotion.create");
	Route::get("/students/promotions/edit/{rule}", "StudentPromotionRuleController@edit")->name("students.promotion.edit");
	Route::post("/students/promotions/store", "StudentPromotionRuleController@store")->name("students.promotion.store");
	Route::put("/students/promotions/update/{rule}", "StudentPromotionRuleController@update")->name("students.promotion.update");
	Route::delete("/students/promotions/remove/{rule}", "StudentPromotionRuleController@destroy")->name("students.promotion.remove");
//promotion
Route::get( '/promotion/list', 'PromotionController@index' );
Route::get( '/promotion/create', 'PromotionController@create' );
Route::post( '/promotion/export', 'PromotionController@export' );




//documents
	//list
	Route::get( '/document/get/{name}', 'DocumentsController@index' );
	//add
	Route::post( '/document/add/{name}', 'DocumentsController@store' );
	//edit
	Route::get( '/document/edit/list/{id}', 'DocumentsController@edit' );
	Route::post( '/document/edit/{name}/{id}', 'DocumentsController@update' );
	//delete
	Route::delete( '/document/delete/{id}', 'DocumentsController@destroy' );
	//subjects
	//============= frozen ===========
	// Route::get( '/subjects', 'SubjectController@index' );
	// Route::get( '/subjects/add-new', 'SubjectController@addNewSubjaect' );
	// Route::post( '/subjects/add', 'SubjectController@store' );
	// Route::post( '/subjects/create', 'SubjectController@create' );
	// Route::get( '/subject/delete/{id}', 'SubjectController@destroy' );

	// =============== NEW VERSION OF SUBJECTS @UG =============
	Route::get("/subjects", "UgSubjectController@index")->name("admin.subjects");
	Route::get("/subjects/add-new", "UgSubjectController@create");
	Route::post("/subject/store", "UgSubjectController@store")->name("admin.subject.store");
	Route::get("/subjects/{subject}/edit", "UgSubjectController@edit")->name("admin.subjects.edit");
	Route::patch("/subjects/{subject}/update", "UgSubjectController@update")->name("admin.subject.update");
	Route::delete("/subjects/{subject}/destroy", "UgSubjectController@destroy")->name("admin.subject.destroy");
	Route::post("/subjects/{subject}/restore", "UgSubjectController@restore")->name("admin.subject.restore");
	Route::delete("/subjects/{subject}/force-delete", "UgSubjectController@forceDestroy")->name("admin.subject.force-delete");


Route::get( '/standardLink/id-card/{id}', 'StandardsLinkController@idcard' );
Route::get( '/standardLink/id-card-print/{id}', 'StandardsLinkController@printidcard' );


//recurring events
Route::get( '/events', 'EventsController@index' );
Route::get( '/events/list', 'EventsController@list' );
Route::get( '/events/show', 'EventsController@events' );
Route::post( '/events/create', 'EventsController@store' );
Route::post( '/events/update/{id}', 'EventsController@update' );
Route::post( '/events/changeevent/{id}', 'EventsController@changeevent' );
Route::post( '/events/validateedit/{id}', 'EventsController@validateedit' );
Route::get( '/events/edit/{id}', 'EventsController@edit' );
Route::get( '/events/show/details/{id}', 'EventsController@show' );
Route::get( '/events/showdetails/{id}', 'EventsController@showdetails' );
Route::get( '/events/details/{id}', 'EventsController@details' );
Route::delete( '/events/delete/{id}', 'EventsController@destroy' );

Route::post( '/event/approve/{id}', 'EventsController@eventapprove' );

//Settings
// These are defined in routes/setting.php with fullschooladmin middleware.
// Kept here commented to prevent accidental duplicate registration:
// Route::get( '/settings/generalsettings', 'Setting\GeneralController@create' );
// Route::post( '/settings/generalsettings', 'Setting\GeneralController@store' );
// Route::get( '/settings/maintenancesettings', 'Setting\MaintenanceController@create' );
// Route::post( '/settings/maintenancesettings', 'Setting\MaintenanceController@store' );
// Route::get( '/settings/seodetailsettings', 'Setting\SeoDetailController@create' );
// Route::post( '/settings/seodetailsettings', 'Setting\SeoDetailController@store' );
//password and avatar

// One change-password page for every role: /account/password.
Route::redirect('/changepassword', '/account/password');

Route::get( '/changeavatar', 'UserProfileController@changeavatar' );
Route::post( '/changeavatar', 'UserProfileController@updatechangeavatar' );
Route::get( '/getavatar', 'UserProfileController@getavatar' );

Route::get( '/editprofile', 'UserProfileController@edit' );
Route::get( '/profile', 'UserProfileController@create' );
Route::post( '/profile', 'UserProfileController@update' );

//Export

Route::get( '/export', 'ExportMemberController@index' );
Route::get( '/exportUsers', 'ExportMemberController@exportUsers' );

// Custom Export
Route::post( '/student/export', 'ExportMemberController@studentexport' );
Route::get( '/student/export', 'ExportMemberController@studentexports' );
Route::post( '/student/pdf', 'ExportMemberController@exportpdf' );
Route::get( '/student/pdf', 'ExportMemberController@exportpdfs' );
Route::post( '/teacher/export', 'TeacherImportExportController@teacherexport' );
Route::get( '/teacher/export', 'TeacherImportExportController@teacherexports' );
Route::post( '/staff/export', 'StaffController@staffexport' );
Route::get( '/staff/export', 'StaffController@staffexports' );

//import

// T-118: the legacy UsersImport path wrote outside OnboardingEngine and could
// die mid-file on dd(). The students import page runs the engine-backed upload.
Route::get('/import', fn () => redirect('/admin/students/import'));
Route::post('/importUsers', fn () => redirect('/admin/students/import')
    ->with('successmessage', 'Use the Import students page; it reports every skipped row.'));
Route::get( '/downloadformat', 'ImportMemberController@downloadFormat' );

//without approval homework -- do not remove
/*//homework
	//index
	Route::get( '/homeworks', 'HomeWorkController@index' );

	//add
	Route::get( '/homework/list', 'HomeWorkController@list' );
	Route::get( '/homework/show/list', 'HomeWorkController@showList' );
	Route::get( '/homework/add', 'HomeWorkController@create' );
	Route::post( '/homework/add', 'HomeWorkController@store' );

	//show
	Route::get( '/homework/show/{id}', 'HomeWorkController@show' );

	//edit
	Route::get( '/homework/edit/list/{id}', 'HomeWorkController@editList' );
	Route::get( '/homework/edit/{id}', 'HomeWorkController@edit' );
	Route::post( '/homework/edit/{id}', 'HomeWorkController@update' );
	//delete
	Route::get( '/homework/delete/{id}', 'HomeWorkController@destroy' );*/
//without approval homework -- do not remove

//with approval
//homework
	//index
	Route::get( '/homeworks', 'Approval\HomeWorkController@index' );

	Route::post( '/homework/status/update', 'Approval\HomeworkApprovalController@update' );

	//add
	Route::get( '/homework/list', 'Approval\HomeWorkController@list' );
	Route::get( '/homework/show/{status}/list', 'Approval\HomeWorkController@showList' );
	Route::get( '/homework/add', 'Approval\HomeWorkController@create' );
	Route::post( '/homework/add', 'Approval\HomeWorkController@store' );

	//show
	Route::get( '/homework/show/{id}', 'Approval\HomeWorkController@show' );

	//edit
	Route::get( '/homework/edit/list/{id}', 'Approval\HomeWorkController@editList' );
	Route::get( '/homework/edit/{id}', 'Approval\HomeWorkController@edit' );
	Route::post( '/homework/edit/{id}', 'Approval\HomeWorkController@update' );
	//delete
	Route::delete( '/homework/delete/{id}', 'Approval\HomeWorkController@destroy' );
	Route::get( '/homework/viewers/{id}', 'Approval\HomeWorkController@view' );

	//approve
    Route::post('/homework/approve/{id}', 'Approval\HomeworkApprovalController@approve');

    //reject
    Route::post('/homework/reject/{id}', 'Approval\HomeworkApprovalController@reject');
//with approval

//student homework
    //show
    Route::get( '/studenthomeworks/{id}', 'StudentHomeworkController@list' );
    Route::get( '/studenthomework/show/{id}', 'StudentHomeworkController@show' );

    //edit
    Route::post( '/studenthomework/edit/{id}', 'StudentHomeworkController@update' );

//attendance
	// One-click register (#1277), for a school admin, any class in this school.
	Route::get('/attendance/register', [\App\Http\Controllers\Teacher\AttendanceController::class, 'register'])->name('admin.attendance.register');
	Route::post('/attendance/register', [\App\Http\Controllers\Teacher\AttendanceController::class, 'saveRegister'])->name('admin.attendance.register.save');
	//add
	Route::get('/attendance', 'AttendanceController@index')->name('admin.attendance.index');
	Route::get( '/attendance/list', 'AttendanceController@list' );
	Route::get( '/attendance/add', 'AttendanceController@create' );
	Route::post( '/attendance/add', 'AttendanceController@store' );
	//export
	Route::get( '/attendance/export/{standardLink_id}', 'AttendanceController@export' );
	//absentees - dashboard
	Route::get( '/absentees/student', 'AttendanceController@student' );
	Route::get( '/absentees/student/list', 'AttendanceController@studentList' );
	Route::get( '/absentees/teacher', 'AttendanceController@teacher' );


//noticeboard
	//index
	Route::get( '/notices', 'NoticeBoardController@index' );
	//add
	Route::get( '/notice/list', 'NoticeBoardController@list' );
	Route::get( '/notice/add', 'NoticeBoardController@create' );
	Route::post( '/notice/add', 'NoticeBoardController@store' );
	Route::get( '/notice/show/list', 'NoticeBoardController@showList' );
	//edit
	Route::get( '/notice/show/{id}', 'NoticeBoardController@show' );
	Route::get( '/notice/edit/{id}', 'NoticeBoardController@edit' );
	Route::post( '/notice/update/{id}', 'NoticeBoardController@update' );
	//delete
	Route::delete( '/notice/delete/{id}', 'NoticeBoardController@destroy' );
	//backgroundImage
	Route::post( '/notice/background/add', 'NoticeBoardController@addimage' );

//leave types
	//index
	Route::get( '/leavetypes', 'LeaveTypesController@index' );
	//add
	Route::get( '/leavetype/add', 'LeaveTypesController@create' );
	Route::post( '/leavetype/add', 'LeaveTypesController@store' );
	//edit
	Route::get( '/leavetype/edit/{id}', 'LeaveTypesController@edit' );
	Route::post( '/leavetype/edit/{id}', 'LeaveTypesController@update' );
	//delete
	Route::delete( '/leavetype/delete/{id}', 'LeaveTypesController@destroy' );

// //videos
// 	//index
//     Route::get( '/videos/list', 'VideosController@standardlist' );
// 	Route::get( '/files', 'VideosController@index' );
// 	Route::get( '/file/list/{type}', 'VideosController@list' );

// 	//add
// 	Route::get( '/file/add', 'VideosController@create' );
// 	Route::post( '/file/add', 'VideosController@store' );
// 	Route::post( '/storevideos', 'VideosController@videostore' );
// 	Route::post( '/storeimage', 'VideosController@storeimage' );
// 	Route::post( '/sessionsave', 'VideosController@save' );

// 	//show
// 	Route::get( '/file/show/{id}', 'VideosController@show' );

// 	Route::get( '/video/show', 'VideosController@view' );

// 	//edit
// 	Route::get( '/file/edit/{id}', 'VideosController@edit' );
// 	Route::post( '/file/edit/{id}', 'VideosController@update' );
// 	Route::get( '/videos/download/{id}', 'VideosController@downloadattachments' );

// 	//delete
// 	Route::get( '/file/delete/{id}', 'VideosController@destroy' );
// 	Route::get( '/file/viewers/{id}', 'VideosController@viewers' );



//event_gallery
Route::post( '/upload/photos/{event_id}', 'EventGalleryController@store' );
Route::get( '/display/photos/{event_id}', 'EventsController@showimage' );
Route::get( '/getphoto/{event_id}', 'EventGalleryController@getPhoto' );

//magazine
Route::get( '/magazines', 'BulletinsController@index' );
Route::get( '/magazine/create', 'BulletinsController@create' );
Route::post( '/magazine/create', 'BulletinsController@store' );
Route::get( '/magazine/getDate', 'BulletinsController@getDate' );
Route::delete( '/magazine/delete/{id}', 'BulletinsController@destroy' );
Route::get( '/magazine/download/{id}', 'BulletinsController@downloadattachments' );

// Report Cards (per-class batch PDF generation + download)
Route::prefix('reports/cards')->name('admin.reports.cards.')->group(function () {
    Route::get('/', 'ReportCardsController@index')->name('index');
    Route::post('/report-kind', 'ReportCardsController@updateReportKind')->name('report-kind');
    Route::get('/progressive-rules', 'ProgressiveReportRulesController@edit')->name('progressive-rules');
    Route::post('/progressive-rules', 'ProgressiveReportRulesController@update')->name('progressive-rules.update');
    Route::post('/progressive-rules/reset', 'ProgressiveReportRulesController@reset')->name('progressive-rules.reset');
    Route::get('/history', 'ReportCardsController@history')->name('history');
    Route::post('/template', 'ReportCardsController@updateTemplate')->name('template');
    Route::get('/preview/{template}', 'ReportCardsController@previewTemplate')->name('preview');
    Route::get('/download/{stdLink}', 'ReportCardsController@downloadClass')->name('download');
    Route::get('/merged/{stdLink}', 'ReportCardsController@downloadMerged')->name('merged');
Route::get('/combined-marksheet/{stdLink}', 'ReportCardsController@combinedMarksheet')->name('combinedMarksheet');
    Route::get('/missing', 'ReportCardsController@missingMarksPdf')->name('missing');
    Route::get('/generation/{generation}/download', 'ReportCardsController@downloadGeneration')->name('generation.download');
    Route::get('/{stdLink}/student/{learner}/preview', 'ReportCardsController@previewStudent')->name('student.preview');
    Route::get('/{stdLink}/student/{learner}/download', 'ReportCardsController@downloadStudent')->name('student.download');
});

// Data exports index (sidebar "Data exports" → /admin/reports). Report cards
// stay on /admin/reports/cards, a separate menu row for head teachers.
// Fee and parent downloads stay outside this gate. Fees and Parents are still
// in the head-teacher menu, and those pages link to these two URLs.
Route::get( '/report/fees', 'ReportsController@exportFee' );
Route::get( '/report/parents', 'ReportsController@exportParent' );

Route::middleware('can:full-school-admin')->group(function () {
Route::get( '/reports', 'ReportsController@report' );
Route::get( '/report/events', 'ReportsController@eventReport' );
//Route::get( '/report/index', 'ReportsController@index' );
//Route::get( '/report/show/{id}', 'ReportsController@show' );
//Route::post( '/report/filter', 'ReportsController@create' );
Route::get( '/report/downloadholidayformat', 'ReportsController@holidayFormat' );
Route::get( '/report/holidays', 'ReportsController@holidayCreate' );
Route::post( '/report/importHolidays', 'ReportsController@holidayImport' );
Route::get( '/report/exportHolidays', 'ReportsController@holidayExport' );
Route::get( '/report/birthday/{type}', 'ReportsController@exportBirthday' );
//Route::get( '/report/anniversary', 'ReportsController@exportAnniversary' ); // Method doesn't exist in controller
Route::get( '/report/activeStudents', 'ReportsController@exportActiveStudents' );
Route::get( '/report/exitStudents', 'ReportsController@exportExitStudents' );
Route::get( '/report/suspendedStudents', 'ReportsController@exportSuspendedStudents' );

Route::get( '/report/currentstock', 'ReportsController@currentstock' );
Route::get( '/report/monthlypurchase', 'ReportsController@monthlypurchase' );
Route::get( '/report/monthlysales', 'ReportsController@monthlysales' );
});

//payment
Route::get( '/payment/index/{id}', 'PaymentController@index' );
Route::post( '/payment/response', 'PaymentController@response' );
Route::get( '/payment/subscription', 'PaymentController@Subscription' );

//feedback
	//index
	Route::get( '/feedbacks', 'FeedbackController@index' );
	//reply
	Route::get( '/feedback/edit/{feedbackid}', 'FeedbackController@edit' );
	Route::post( '/feedback/updateStatus/{id}', 'FeedbackController@updateStatus' );
	Route::post( '/feedback/edit/{feedbackid}', 'FeedbackController@update' );

//task
	//add
	Route::get('/task/add/list','TaskController@list');
	Route::get('/tasks','TaskController@index');
	Route::get('/task/add','TaskController@create');
	Route::post('/task/add','TaskController@store');

	//index
	Route::get('/task/list', 'TaskController@showlist');
	Route::post('/task/completed','TaskController@changestatus');

	//show
	Route::get('/task/show/{id}', 'TaskController@show');

	//edit
	Route::get('/task/edit/list/{id}', 'TaskController@editList');
	Route::get('/task/edit/{id}', 'TaskController@edit');
	Route::post('/task/edit/{id}', 'TaskController@update');

	//snooze
	Route::post('/task/snooze/{id}', 'TaskController@snooze');

	//delete
	Route::delete('/task/{id}/delete', 'TaskController@destroy');

//visitor-log
	//index
	Route::get( '/visitorlog', 'VisitorLogController@index' );
	Route::get('/visitorlog/showlist', 'VisitorLogController@showlist');

	//add
	Route::get('/visitorlog/list', 'VisitorLogController@list');
	Route::get('/visitorlog/add','VisitorLogController@create');
	Route::post('/visitorlog/add','VisitorLogController@store');

	//show
	Route::get('/visitorlog/show/{id}','VisitorLogController@show');

	//edit
	Route::get('/visitorlog/edit/{id}', 'VisitorLogController@edit');
	Route::post('/visitorlog/update/{id}', 'VisitorLogController@update');

	//delete
	Route::delete('/visitorlog/delete/{id}', 'VisitorLogController@destroy');

	//print
	Route::get('/visitorlog/view/{id}','VisitorLogController@view');
	Route::get('/visitorlog/print/{id}','VisitorLogController@print');

//call-log
Route::get( '/calllog', 'CallLogController@index' );
Route::get('/calllog/showlist', 'CallLogController@showlist');
Route::get('/calllog/list', 'CallLogController@list');
Route::get('/calllog/add','CallLogController@create');
Route::post('/calllog/add','CallLogController@store');
Route::get('/calllog/show/{id}','CallLogController@show');
Route::get('/calllog/edit/{id}', 'CallLogController@edit');
Route::post('/calllog/update/{id}', 'CallLogController@update');
Route::delete('/calllog/delete/{id}', 'CallLogController@destroy');

//feed
Route::get('/feeds', 'FeedController@index');
Route::get('/feed/list', 'FeedController@list');
Route::get('/feed', 'FeedController@create');
Route::get('/feed/filter', 'FeedController@filter');


//call-log
Route::get( '/postalrecord', 'PostalRecordController@index' );
Route::get('/postalrecord/showlist', 'PostalRecordController@showlist');
Route::get('/postalrecord/list', 'PostalRecordController@list');
Route::get('/postalrecord/add','PostalRecordController@create');
Route::post('/postalrecord/add','PostalRecordController@store');
Route::get('/postalrecord/show/{id}','PostalRecordController@show');
Route::get('/postalrecord/edit/{id}', 'PostalRecordController@edit');
Route::post('/postalrecord/update/{id}', 'PostalRecordController@update');
Route::delete('/postalrecord/delete/{id}', 'PostalRecordController@destroy');

//page category
Route::get( '/classwall/pageCategory/list', 'PageCategoryController@list' );
Route::post( '/classwall/pageCategory/add', 'PageCategoryController@store' );

//page
Route::get( '/classwall/page/list', 'PagesController@list' );
Route::get( '/classwall/pages', 'PagesController@index' );

Route::get( '/classwall/page/add', 'PagesController@create' );
Route::post( '/classwall/page/add', 'PagesController@store' );

Route::get( '/classwall/page/showList/{id}', 'PagesController@showList' );
Route::get( '/classwall/page/show/{id}', 'PagesController@show' );

Route::get( '/classwall/page/editList/{id}', 'PagesController@editList' );
Route::get( '/classwall/page/edit/{id}', 'PagesController@edit' );
Route::post( '/classwall/page/edit/{id}', 'PagesController@update' );

Route::delete( '/classwall/page/delete/{id}', 'PagesController@destroy' );

Route::post( '/classwall/page/follow/{id}', 'PageDetailsController@follow' );
Route::post( '/classwall/page/like/{id}', 'PageDetailsController@like' );
Route::post( '/classwall/page/dislike/{id}', 'PageDetailsController@dislike' );

//post
Route::get( '/classwall/post/list', 'PostsController@indexList' );
Route::get( '/classwall/posts', 'PostsController@index' );

Route::get( '/classwall/post/showList/{id}', 'PostsController@showList' );
Route::get( '/classwall/post/show/{id}', 'PostsController@show' );

Route::delete( '/classwall/post/delete/{id}', 'PostsController@destroy' );

Route::get( '/classwall/post/add/list', 'PostAddController@createList' );
Route::get( '/classwall/post/add', 'PostAddController@create' );
Route::post( '/classwall/post/add', 'PostAddController@store' );
Route::post( '/classwall/post/add/attachment', 'PostAddController@attachment' );

Route::get( '/classwall/post/editList/{id}', 'PostEditController@editList' );
Route::get( '/classwall/post/edit/{id}', 'PostEditController@edit' );
Route::post( '/classwall/post/edit/{id}', 'PostEditController@update' );
Route::post( '/classwall/post/edit/attachment/{id}', 'PostEditController@editAttachment' );

Route::post( '/classwall/post/like/{post_id}', 'PostDetailController@like' );
Route::post( '/classwall/post/dislike/{post_id}', 'PostDetailController@dislike' );
Route::post( '/classwall/post/save/{post_id}', 'PostDetailController@save' );
Route::post( '/classwall/post/unsave/{post_id}', 'PostDetailController@unsave' );

Route::post( '/classwall/post/add/comment/{post_id}', 'PostCommentsController@addComment' );
Route::get( '/classwall/post/edit/commentList/{comment_id}', 'PostCommentsController@editCommentList' );
Route::post( '/classwall/post/edit/comment/{comment_id}', 'PostCommentsController@editComment' );
Route::delete( '/classwall/post/delete/comment/{comment_id}', 'PostCommentsController@destroy' );

Route::get( '/classwall/post/replyComment/{post_comment_id}', 'PostReplyCommentsController@list' );
Route::post( '/classwall/post/reply/add/comment/{post_comment_id}', 'PostReplyCommentsController@addComment' );
Route::post( '/classwall/post/reply/edit/comment/{post_comment_id}', 'PostReplyCommentsController@editComment' );
Route::delete( '/classwall/post/reply/delete/comment/{post_comment_id}', 'PostReplyCommentsController@destroy' );

Route::post( '/classwall/post/comment/like/{comment_id}', 'PostCommentDetailsController@like' );
Route::post( '/classwall/post/comment/dislike/{comment_id}', 'PostCommentDetailsController@dislike' );







Route::get('/notification/list', 'NotificationController@indexList');
Route::get('/notifications', 'NotificationController@index');
Route::post('/notification/read', 'NotificationController@store');
Route::get('/notification/showList', 'NotificationController@showList');


Route::get('/bankdetails/get/{name}', 'BankDetailController@index');
Route::post('/bankdetails/add/{name}', 'BankDetailController@store');
Route::get('/bankdetails/edit/{id}', 'BankDetailController@edit');
Route::post('/bankdetails/update/{id}', 'BankDetailController@update');


// staffAttendance

Route::get( '/attendance/staff/list', 'StaffAttendanceController@list')->name("admin.attendance.staff.list");
Route::get( '/attendance/staff/add', 'StaffAttendanceController@create');
Route::post( '/attendance/staff/add', 'StaffAttendanceController@store')->name("admin.attendance.staff.add");

Route::get( '/absentees/staff', 'StaffAttendanceController@staff');
Route::get( '/absentees/staff/list', 'StaffAttendanceController@stafflist');

Route::get( '/teacher/attendances/show/{name}', 'StaffAttendanceController@getStudentAttendance');

Route::get( '/teacher/show/attendance/{name}', 'StaffAttendanceController@showAttendance');

Route::get( '/staffs/find', 'StaffController@find');
Route::get( '/staffs', 'StaffController@index');
Route::get( '/staff/show/{name}', 'StaffController@show');
Route::delete('/staff/delete/{name}','StaffController@destroy');
Route::get( '/staff/add', 'StaffController@create');
Route::post( '/staff/add', 'StaffController@store');
Route::get( '/staff/edit/{name}', 'StaffController@edit');
Route::post( '/staff/edit/{name}', 'StaffController@update');


// Emergency Message

Route::get( '/emergency', 'SendEmergencyMessageController@create');
Route::post( '/emergency/send', 'SendEmergencyMessageController@store');
Route::post( '/student/shift', 'SendMessageController@shift' );

// ========= ADDED FOR UGANDA'S MODEL ===========
// exams (admin)
Route::get('/exams', 'ExamController@index')->name('admin.exams');
Route::get('/exams/{exam}/marksheet', 'ExamController@marksheet')->name('admin.exams.marksheet');
Route::get('/exams/add-new', 'ExamController@create')->name('admin.exams.create');
// Import marks from a spreadsheet (any exam in the school): page, template, preview, confirm, result
Route::get('/exams/{exam}/marks/import', [\App\Http\Controllers\Admin\MarksImportController::class, 'importPage'])->name('admin.exams.marks.import.page');
Route::get('/exams/{exam}/marks/import/template', [\App\Http\Controllers\Admin\MarksImportController::class, 'importTemplate'])->name('admin.exams.marks.import.template');
Route::post('/exams/{exam}/marks/import/preview', [\App\Http\Controllers\Admin\MarksImportController::class, 'importPreview'])->name('admin.exams.marks.import.preview');
Route::post('/exams/{exam}/marks/import/confirm', [\App\Http\Controllers\Admin\MarksImportController::class, 'importConfirm'])->name('admin.exams.marks.import.confirm');
Route::get('/exams/{exam}/marks/import/result', [\App\Http\Controllers\Admin\MarksImportController::class, 'importResult'])->name('admin.exams.marks.import.result');
// Route::get('/exams/classes/all', 'ExamController@sections')->name('admin.exams.classes.all');
Route::get('/exams/{exam}/edit', 'ExamController@edit')->name('admin.exams.edit');
Route::put('/exams/{exam}/update', 'ExamController@update')->name('admin.exams.update');
Route::post('/exams/store', 'ExamController@store')->name('admin.exams.store');
Route::delete('/exams/{examId}/archive', 'ExamController@archive')->name('admin.exams.archive');


// Exam sets — one action creates a term's exams for every class and subject.
Route::get('/exams/sets', [\App\Http\Controllers\Admin\ExamSetController::class, 'index'])->name('admin.exam-sets.index');
Route::get('/exams/sets/create', [\App\Http\Controllers\Admin\ExamSetController::class, 'create'])->name('admin.exam-sets.create');
Route::post('/exams/sets', [\App\Http\Controllers\Admin\ExamSetController::class, 'store'])->name('admin.exam-sets.store');
// One exam set is one exam type in one term (boards X1 and X2). /exams/sets/{batch} is kept for older links.
Route::get('/exams/sets/{term}/{type}', [\App\Http\Controllers\Admin\ExamSetController::class, 'show'])->whereNumber('term')->whereNumber('type')->name('admin.exam-sets.show');
Route::patch('/exams/sets/{term}/{type}/dates', [\App\Http\Controllers\Admin\ExamSetController::class, 'updateDates'])->whereNumber('term')->whereNumber('type')->name('admin.exam-sets.dates');
Route::delete('/exams/sets/{term}/{type}', [\App\Http\Controllers\Admin\ExamSetController::class, 'destroy'])->whereNumber('term')->whereNumber('type')->name('admin.exam-sets.destroy');
Route::get('/exams/sets/{batch}', [\App\Http\Controllers\Admin\ExamSetController::class, 'legacyShow'])->whereNumber('batch')->name('admin.exam-sets.legacy');

Route::get('/marks', 'MarksController@classExamOverview')->name('admin.marks');
Route::get('/marks/filter', 'MarksController@classExamOverview')->name('admin.marks.filter');
Route::get('/marks/classes/{section?}', 'ClassMarksController@show')->whereNumber('section')->name('admin.marks.classes');
// Task 9 Tier 2: release marks to parents (demo-bound numbers only for now).
Route::get('/marks/releases', [\App\Http\Controllers\MarksReleaseController::class, 'index'])->name('admin.marks.releases.index');
Route::get('/marks/releases/new', [\App\Http\Controllers\MarksReleaseController::class, 'create'])->name('admin.marks.releases.create');
Route::post('/marks/releases/preview', [\App\Http\Controllers\MarksReleaseController::class, 'preview'])->name('admin.marks.releases.preview');
Route::post('/marks/releases', [\App\Http\Controllers\MarksReleaseController::class, 'store'])->name('admin.marks.releases.store');
Route::get('/marks/releases/{release}', [\App\Http\Controllers\MarksReleaseController::class, 'show'])->whereNumber('release')->name('admin.marks.releases.show');
Route::post('/marks/releases/{release}/cancel', [\App\Http\Controllers\MarksReleaseController::class, 'cancelSchedule'])->whereNumber('release')->name('admin.marks.releases.cancel');
Route::post('/marks/releases/{release}/schedule', [\App\Http\Controllers\MarksReleaseController::class, 'changeSchedule'])->whereNumber('release')->name('admin.marks.releases.schedule');
Route::post('/marks/releases/{release}/retry', [\App\Http\Controllers\MarksReleaseController::class, 'retryMessage'])->whereNumber('release')->name('admin.marks.releases.retry');
Route::post('/marks/releases/{release}/reopen', [\App\Http\Controllers\MarksReleaseController::class, 'reopen'])->whereNumber('release')->name('admin.marks.releases.reopen');
Route::post('/promotion', "MarksController@promoteStudents")->name('admin.students.promote');
Route::get("/marks/student/{user}/class/{class}/{exam}", "GetStudentsMarks@GetStudentMarks")->name("admin.marks.student.class");
Route::get("/report/student/{learner}/class/{class}/{exam}", "GetStudentsMarks@redirectLegacyReport")->name("admin.report.student.class");
Route::get('/marks/download/', "DownloadMarksSheet@download")->name("admin.marksheet.download");

// ===== Exam Marks Submissions (Lock / Reopen) =====
Route::get('/marks/submissions', 'ExamMarksSubmissionController@index')->name('admin.marks.submissions');
Route::get('/marks/submissions/{exam}', 'ExamMarksSubmissionController@show')->name('admin.marks.submissions.show');
Route::post('/marks/submissions/{exam}/lock', 'ExamMarksSubmissionController@lock')->name('admin.marks.submissions.lock');
Route::post('/marks/submissions/{exam}/reopen', 'ExamMarksSubmissionController@reopen')->name('admin.marks.submissions.reopen');
Route::post('/marks/submissions/approve-selected', [\App\Http\Controllers\Admin\ExamMarksSubmissionController::class, 'approveSelected'])->name('admin.marks.submissions.approve-selected');
Route::post('/marks/submissions/{exam}/approve', 'ExamMarksSubmissionController@approve')->name('admin.marks.submissions.approve');
Route::post('/marks/submissions/{exam}/reject', 'ExamMarksSubmissionController@reject')->name('admin.marks.submissions.reject');

// Optional later: full resource or more actions
// Route::resource('exams', 'Admin\ExamController')->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
// handle classes — same hidden Classes and streams item.
Route::middleware('can:full-school-admin')->group(function () {
Route::get("/school-identity", "SchoolIdentityController@edit")->name("admin.school-identity");
Route::post("/school-identity", "SchoolIdentityController@update")->name("admin.school-identity.update");
Route::get("/classes/link-section/{section}", "ClassLinkController@confirm")->whereNumber('section')->name("admin.classes.link-section");
Route::post("/classes/link-section/{section}", "ClassLinkController@store")->whereNumber('section')->name("admin.classes.link-section.store");
Route::get("/classes/add", "ClassesController@create")->name("admin.classes.add");
Route::post("/classes/store", "ClassesController@store")->name("admin.classes.store");
});

// ========== ACADEMIC TERM ============
// Same Settings row as academic years. School admin only.
Route::middleware('can:full-school-admin')->group(function () {
Route::get("/academic-term", "Academics\AcademicTermController@index")->name("admin.academic-term");
Route::get("/academic-term/create", "Academics\AcademicTermController@create")->name("admin.academic-term.create");
Route::post("/academic-term/store", "Academics\AcademicTermController@store")->name("admin.academic-term.store");
Route::get("/academic-term/{term}/edit", "Academics\AcademicTermController@edit")->name("admin.academic-term.edit");
Route::patch("/academic-term/{termId}/update", "Academics\AcademicTermController@update")->name("admin.academic-term.update");
Route::delete("/academic-term/{termId}/destroy", "Academics\AcademicTermController@destroy")->name("admin.academic-term.destroy");
Route::get("/academic-term/{termId}/make-current", "Academics\AcademicTermController@confirmCurrent")->whereNumber('termId')->name("admin.academic-term.make-current");
Route::post("/academic-term/{termId}/make-current", "Academics\AcademicTermController@makeCurrent")->whereNumber('termId')->name("admin.academic-term.make-current.store");
});

// ============== FEES STRUCTURE =================
Route::get("/fees-categories", "Academics\FeesCategoryController@index")->name("admin.fees-categories");
Route::get("/fees-categories/create", "Academics\FeesCategoryController@create")->name("admin.fees-categories.create");
Route::post("/fees-categories/store", "Academics\FeesCategoryController@store")->name("admin.fees-categories.store");
Route::delete("/fees-categories/{fee}/destroy", "Academics\FeesCategoryController@destroy")->name("admin.fees-categories.destroy");
Route::get("/fees-categories/{fee}/edit", "Academics\FeesCategoryController@edit")->name("admin.fees-categories.edit");
Route::patch("/fees-categories/{fee}/update", "Academics\FeesCategoryController@update")->name("admin.fees-categories.update");

// Fee payment records
Route::get("/fees/payments", "FeePaymentController@index")->name("admin.fee-payments");
Route::post("/fees/payments/reminders", "FeePaymentController@sendReminders")->name("admin.fee-payments.reminders");
Route::get("/fees/payments/students", "FeePaymentController@searchStudents")->name("admin.fee-payments.students");
Route::get("/fees/payments/create", "FeePaymentController@create")->name("admin.fee-payments.create");
Route::post("/fees/payments/store", "FeePaymentController@store")->name("admin.fee-payments.store");

// grading system @UG
Route::get("/grades", "Academics\SchoolGradingSystemController@index")->name("admin.grades");
Route::get("/grades/create", "Academics\SchoolGradingSystemController@create")->name("admin.grades.create");
Route::post("/grades/store", "Academics\SchoolGradingSystemController@store")->name("admin.grades.store");
// Route::post("/grades/store", "Academics\SchoolGradingSystemController@storeMany")->name("admin.grades.store-many");
Route::delete("/grades/{grade}", "Academics\SchoolGradingSystemController@destroy")->name("admin.grades.remove");
Route::get("/grades/{grade}/edit", "Academics\SchoolGradingSystemController@edit")->name("admin.grades.edit");
Route::put("/grades/{grade}/", "Academics\SchoolGradingSystemController@update")->name("admin.grades.update");

// subscriptions
Route::get('/subscriptions', "SubscriptionController@index")->name('admin.subscriptions.index');
Route::post('/subscriptions', "SubscriptionController@store")->name('admin.subscriptions.store');
Route::get('/subscriptions/submit', "SubscriptionController@create")->name('admin.subscriptions.create');
Route::get('/subscriptions/{subscription}', "SubscriptionController@show")->name('admin.subscriptions.show');
Route::get('/subscriptions/{subscription}', "SubscriptionController@edit")->name('admin.subscriptions.edit');
Route::put('/subscriptions/{subscription}', "SubscriptionController@update")->name('admin.subscriptions.update');

// Approvals
Route::get('/approvals', 'ApprovalController@inbox')->name('admin.approvals.inbox');
Route::post('/approvals/{approval}/approve', 'ApprovalController@approve')->name('admin.approvals.approve');
Route::post('/approvals/{approval}/reject', 'ApprovalController@reject')->name('admin.approvals.reject');

// Fee reconciliation
Route::get('/fees/payments/unmatched', 'FeePaymentController@unmatched')->name('admin.fee-payments.unmatched');
Route::post('/fees/payments/unmatched/{transaction}/match', 'FeePaymentController@matchTransaction')->name('admin.fee-payments.match');

//Addons

// Health records are per-student under admin/student/health/{userId}
Route::get('/health', 'StudentHealthOverviewController@index')->name('admin.health');

Route::get('/messages', function () {
    return view('admin.messages.index');
})->name('admin.messages');

// Library module — school admin book management
Route::prefix('library')->name('admin.library.')->group(function () {
    // Books
    Route::get('/books', 'LibraryController@bookIndex')->name('books');
    Route::get('/books/create', 'LibraryController@bookCreate')->name('books.create');
    Route::post('/books', 'LibraryController@bookStore')->name('books.store');
    Route::get('/books/{id}/edit', 'LibraryController@bookEdit')->name('books.edit');
    Route::post('/books/{id}', 'LibraryController@bookUpdate')->name('books.update');
    Route::delete('/books/{id}', 'LibraryController@bookDestroy')->name('books.destroy');
    // Lending
    Route::get('/lends', 'LibraryController@lendIndex')->name('lends');
    Route::get('/lends/create', 'LibraryController@lendCreate')->name('lends.create');
    Route::post('/lends', 'LibraryController@lendStore')->name('lends.store');
    Route::post('/lends/{id}/return', 'LibraryController@lendReturn')->name('lends.return');
    // Library cards
    Route::get('/cards', 'LibraryController@cardIndex')->name('cards');
});

// Seed MoE default grading scales for the school
Route::post('/grades/seed-defaults', function (\Illuminate\Http\Request $req) {
    \App\Helpers\GradingHelper::seedAllGradingForSchool(\Illuminate\Support\Facades\Auth::user()->school_id);
    return redirect()->route('admin.grades')->with('successmessage', 'Default MoE grading scales seeded.');
})->name('admin.grades.seed');

// Calendar — redirect to events
Route::get('/calendar', function () {
    return redirect('/admin/events');
});

// Settings index — handled in routes/setting.php with fullschooladmin middleware
// Route::get('/settings', function () {
//     return redirect('/admin/settings/generalsettings');
// });

// Transport routes
Route::prefix('transport')->name('admin.transport')->group(function () {
    Route::get('/', 'TransportController@index')->name('');
    Route::get('/create', 'TransportController@create')->name('.create');
    Route::post('/', 'TransportController@store')->name('.store');
    Route::get('/{id}/edit', 'TransportController@edit')->name('.edit');
    Route::post('/{id}', 'TransportController@update')->name('.update');
    Route::delete('/{id}', 'TransportController@destroy')->name('.destroy');
});

Route::get('/addon', function () {
    return view('admin.addon.index');
});

Route::get('/addon/{name}/detail', function () {
    return view('admin.addon.detail');
});
