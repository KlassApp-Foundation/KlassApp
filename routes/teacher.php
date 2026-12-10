<?php

//dashboard
Route::get( '/dashboard', 'DashboardController@index' )->name('teacher.dashboard');

// Class-teacher self-setup (entered from the personal or staff link).
Route::get('/class-setup', [\App\Http\Controllers\TeacherSetup\TeacherClassSetupPageController::class, 'show'])
    ->name('teacher.setup.class');
Route::get('/timetable', [\App\Http\Controllers\Admin\TimetableSlotController::class, 'teacherIndex'])->name('teacher.timetable.index');
Route::get('/timetable/create', [\App\Http\Controllers\Admin\TimetableSlotController::class, 'teacherCreate'])->name('teacher.timetable.create');
Route::post('/timetable', [\App\Http\Controllers\Admin\TimetableSlotController::class, 'teacherStore'])->name('teacher.timetable.store');
Route::get('/timetable/{slot}/edit', [\App\Http\Controllers\Admin\TimetableSlotController::class, 'teacherEdit'])->name('teacher.timetable.edit');
Route::put('/timetable/{slot}', [\App\Http\Controllers\Admin\TimetableSlotController::class, 'teacherUpdate'])->name('teacher.timetable.update');
Route::delete('/timetable/{slot}', [\App\Http\Controllers\Admin\TimetableSlotController::class, 'teacherDestroy'])->name('teacher.timetable.destroy');
Route::get( '/attendance', 'AttendanceController@index' )->name('teacher.attendance.index');
Route::get( '/attendance/add', 'AttendanceController@create' )->name('teacher.attendance.create');
Route::get( '/attendance/register', 'AttendanceController@register' )->name('teacher.attendance.register');
Route::post( '/attendance/register', 'AttendanceController@saveRegister' )->name('teacher.attendance.register.save');

Route::get('/classes', function () {
    return view('class-roster.index');
})->name('teacher.classes.index');
Route::get('/classes/{section}/manage', function ($section) {
    return view('class-roster.show', [
        'sectionId' => (int) $section,
        'academicYearId' => request()->integer('academic_year_id') ?: null,
    ]);
})->whereNumber('section')->name('teacher.classes.manage');
Route::get('/classes/{section}', function ($section) {
    return redirect()->route('teacher.classes.manage', [
        'section' => $section,
        'academic_year_id' => request()->integer('academic_year_id') ?: null,
    ]);
})->whereNumber('section')->name('teacher.classes.show');
Route::get('/student/edit/{id}', [\App\Http\Controllers\Teacher\StudentController::class, 'edit'])->name('teacher.student.edit');
Route::get('/student/edit-data/{id}', [\App\Http\Controllers\Teacher\StudentController::class, 'data'])->name('teacher.student.data');
Route::post('/student/edit-validation/{id}', [\App\Http\Controllers\Teacher\StudentController::class, 'validation'])->name('teacher.student.validation');
Route::post('/student/edit/{id}', [\App\Http\Controllers\Teacher\StudentController::class, 'update'])->name('teacher.student.update');
Route::get( '/dashboard/timetable', 'DashboardController@timetable' );
Route::get( '/dashboard/tasklist/{task_flag}','DashboardController@list' );
Route::get( '/dashboard/task/count','DashboardController@listCount' );

//calendar
Route::get( '/events','EventsController@index' );
Route::get( '/events/show', 'EventsController@events' );
Route::get( '/events/details/{id}', 'EventsController@details' );
Route::get( '/events/showdetails/{id}', 'EventsController@showdetails' );

//without approval assignment -- do not remove
/*//assignment
//index
Route::get( '/assignment/show/list', 'AssignmentController@showList' );
Route::get( '/assignments', 'AssignmentController@index' );
//add
Route::get( '/assignment/list', 'AssignmentController@list' );
Route::get( '/assignment/add', 'AssignmentController@create' );
Route::post( '/assignment/add', 'AssignmentController@store' );
//edit
Route::get( '/assignment/edit/list/{id}', 'AssignmentController@show' );
Route::get( '/assignment/edit/{id}', 'AssignmentController@edit' );
Route::post( '/assignment/edit/{id}', 'AssignmentController@update' );
//delete
Route::get( '/assignment/delete/{id}', 'AssignmentController@destroy' );*/
//without approval assignment -- do not remove

Route::group([ 'namespace' =>'Approval' ], function () {
    //with approval  
    //assignment
        //index
        Route::get( '/assignment/list/{status}', 'AssignmentController@showList' );
        Route::get( '/assignments', 'AssignmentController@index' );
        //add
        Route::get( '/assignment/add/list', 'AssignmentController@list' );
        Route::get( '/assignment/add', 'AssignmentController@create' );
        Route::post( '/assignment/add', 'AssignmentController@store' );
        //edit
        Route::get( '/assignment/edit/list/{id}', 'AssignmentController@show' );
        Route::get( '/assignment/edit/{id}', 'AssignmentController@edit' );
        Route::post( '/assignment/edit/{id}', 'AssignmentController@update' );
        //delete
        Route::delete( '/assignment/delete/{id}', 'AssignmentController@destroy' );
         Route::get( '/assignment/viewers/{id}', 'AssignmentController@view' );

        //assignment-approval
        Route::group(['middleware' => ['designation:principal']], function () {
            //approve
            Route::post('/assignment/approve/{id}', 'AssignmentApprovalController@approve');

            //reject
            Route::post('/assignment/reject/{id}', 'AssignmentApprovalController@reject');
        });
    //with approval  
});

//student assignment
Route::get( '/assignment/show/list/{id}', 'StudentAssignmentController@showAssignmentList' );
Route::get( '/assignment/show/{id}', 'StudentAssignmentController@index' );
//add
Route::post( '/assignment/addMarks/{id}', 'StudentAssignmentController@store' );
//edit
Route::get( '/assignment/show/edit/list/{id}', 'StudentAssignmentController@show' );
Route::post( '/assignment/editMarks/{id}', 'StudentAssignmentController@update' );
//leave application
Route::get( '/leave/list', 'LeaveController@list' );
Route::get( '/leave/pendingCount', 'LeaveController@pendingCount' );
Route::get( '/leaves', 'LeaveController@index' );
//add
Route::get( '/leave/add/list', 'LeaveController@createList' );
Route::get( '/leave/add', 'LeaveController@create' );
Route::post( '/leave/add', 'LeaveController@store' );
//show
Route::get( '/leave/show/{id}', 'LeaveController@view' );
//edit
Route::get( '/leave/edit/list/{id}', 'LeaveController@show' );
Route::get( '/leave/edit/{id}', 'LeaveController@edit' );
Route::post( '/leave/edit/{id}', 'LeaveController@update' );

//delete
Route::delete( '/leave/delete/{id}', 'LeaveController@destroy' );

//holiday
Route::get( '/holidays/list', 'HolidaysController@list' );
Route::get('/holidays','HolidaysController@index');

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

//password and avatar

// One change-password page for every role: /account/password.
Route::redirect('/changepassword', '/account/password');

Route::get( '/changeavatar', 'UserProfileController@changeavatar' );
Route::post( '/changeavatar', 'UserProfileController@updatechangeavatar' );
Route::get( '/getavatar', 'UserProfileController@getavatar' );

//activitylog
Route::get( '/activity', 'ActivityLogController@index' );

//chat room
// Route::get( '/chats', 'ChatController@index' );
// Route::get( '/chat/{room}', 'ChatController@show' );

//Private chat room
Route::get( '/conversations', 'ConversationController@index' )->name( 'teacher.conversations.index' );
Route::get( '/conversations/create', 'ConversationController@create' )->name( 'teacher.conversations.create' );
Route::get( '/conversations/{conversation}', 'ConversationController@show' )->name( 'teacher.conversations.show' );

Route::group(['middleware' => ['designation:leave_checker']], function () {
    //my leaves
    Route::get('/leave/mylist', 'LeaveController@myList');
    Route::get('/myleaves', 'LeaveController@myIndex');
    //approve
    Route::get('/leave/approve/list/{id}', 'LeaveController@approveList');
    Route::get('/leave/approve/{id}', 'LeaveController@approveCreate');
    Route::post('/leave/approve/{id}', 'LeaveController@approveStore');
    //reject
    Route::get('/leave/reject/{id}', 'LeaveController@rejectCreate');
    Route::post('/leave/reject/{id}', 'LeaveController@rejectStore');
});


//lesson-plan

//index
Route::get('/lessonplan/list/{status}', 'LessonPlanController@list');
Route::get('/lessonplans', 'LessonPlanController@index');

//show
Route::get('/lessonplan/show/{id}', 'LessonPlanController@show');

//print
Route::get('/lessonplan/print/{id}', 'LessonPlanController@print');

//delete
Route::delete( '/lessonplan/delete/{id}', 'LessonPlanController@destroy');

//add
Route::get('/lessonplan/add/list', 'LessonPlanAddController@addList');
Route::get('/lessonplan/add', 'LessonPlanAddController@create');
Route::post('/lessonplan/add', 'LessonPlanAddController@store');
Route::post('/lessonplan/add/stepOne', 'LessonPlanAddController@stepOne');
Route::post('/lessonplan/add/stepTwo/{id}', 'LessonPlanAddController@stepTwo');
Route::post('/lessonplan/add/stepThree/{id}', 'LessonPlanAddController@stepThree');
Route::post('/lessonplan/add/stepFour/{id}', 'LessonPlanAddController@stepFour');

//edit
Route::get('/lessonplan/edit/list/{id}', 'LessonPlanEditController@editList');
Route::get('/lessonplan/edit/{id}', 'LessonPlanEditController@edit');
Route::post('/lessonplan/edit/{id}', 'LessonPlanEditController@update');
Route::post('/lessonplan/edit/stepOne/{id}', 'LessonPlanEditController@stepOne');
Route::post('/lessonplan/edit/stepTwo/{id}', 'LessonPlanEditController@stepTwo');
Route::post('/lessonplan/edit/stepThree/{id}', 'LessonPlanEditController@stepThree');
Route::post('/lessonplan/edit/stepFour/{id}', 'LessonPlanEditController@stepFour');

//lesson-plan-approval
Route::group(['middleware' => ['designation:principal']], function () {
    //approve
    Route::post('/lessonplan/approve/{id}', 'LessonPlanApprovalController@approve');

    //reject
    Route::post('/lessonplan/reject/{id}', 'LessonPlanApprovalController@reject');
});

//standardlinks
Route::get('/standardLink/list','StandardsLinkController@list');
Route::get('/standardLinks','StandardsLinkController@index');
Route::get('/standardLink/show/{id}','StandardsLinkController@show');

//show
Route::get( '/standardLink/show/timetable/{id}', 'StandardsLinkController@showTimetable' );
Route::get( '/standardLink/show/teachers/{id}', 'StandardsLinkController@showTeachers' );
Route::get( '/standardLink/show/students/{id}', 'StandardsLinkController@showStudents' );
Route::get( '/standardLink/show/events/{id}', 'StandardsLinkController@showEvents' );
Route::get( '/standardLink/show/pastExams/{id}', 'StandardsLinkController@showPastExams' );
Route::get( '/standardLink/show/fees/{id}', 'StandardsLinkController@showFees' );


Route::get( '/homework/show/list', 'StandardsLinkDetailsController@showHomework' );
Route::get( '/standardLink/show/student/attendances/{id}', 'StandardsLinkDetailsController@getStudentAttendance' );
Route::get( '/standardLink/show/attendances/{id}', 'StandardsLinkDetailsController@getAttendance' );
Route::post( '/standardLink/show/attendances/{id}', 'StandardsLinkDetailsController@showAttendance' );
Route::get( '/standardLink/show/upcomingExams/{id}', 'StandardsLinkDetailsController@showUpcomingExams' );
Route::get( '/standardLink/show/classwall/{id}', 'StandardsLinkDetailsController@showClassWall' );
Route::get( '/standardLink/show/comments/{post_id}', 'StandardsLinkDetailsController@showComments' );

//attendance
//add
Route::get( '/attendance/list', 'AttendanceController@list' );
Route::post( '/attendance/add', 'AttendanceController@store' );
//export
Route::get( '/attendance/export/{standardLink_id}', 'AttendanceController@export' );

//without approval homework -- do not remove
/*//homework
    //index
    Route::get( '/homework/show/list', 'HomeWorkController@showList' );
    Route::get( '/homeworks', 'HomeWorkController@index' );

    //add
    Route::get( '/homework/list', 'HomeWorkController@list' );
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

Route::group([ 'namespace' =>'Approval' ], function () {
    //with approval  
    //homework
        //index
        Route::get( '/homework/show/{status}/list', 'HomeWorkController@showList' );
        Route::get( '/homeworks', 'HomeWorkController@index' );

        //add
        Route::get( '/homework/list', 'HomeWorkController@list' );
        Route::get( '/homework/add', 'HomeWorkController@create' );
        Route::post( '/homework/add', 'HomeWorkController@store' );

        //show
        Route::get( '/homework/show/{id}', 'HomeWorkController@show' );

        //edit
        Route::get( '/homework/edit/list/{id}', 'HomeWorkController@editList' );
        Route::get( '/homework/edit/{id}', 'HomeWorkController@edit' );
        Route::post( '/homework/edit/{id}', 'HomeWorkController@update' );

        //delete
        Route::delete( '/homework/delete/{id}', 'HomeWorkController@destroy' );
        Route::get( '/homework/viewers/{id}', 'HomeWorkController@view' );
    //with approval  
});

//student homework
    //show
    Route::get( '/studenthomeworks/{id}', 'StudentHomeworkController@list' );
    Route::get( '/studenthomework/show/{id}', 'StudentHomeworkController@show' );

    //edit
    Route::post( '/studenthomework/edit/{id}', 'StudentHomeworkController@update' );

//visitor-log
Route::middleware('teacher.receptionist')->group(function () {
Route::get( '/visitorlog', 'VisitorLogController@index' );
Route::get('/visitorlog/showlist', 'VisitorLogController@showlist');
Route::get('/visitorlog/list', 'VisitorLogController@list');
Route::get('/visitorlog/add','VisitorLogController@create');
Route::post('/visitorlog/add','VisitorLogController@store');
Route::get('/visitorlog/show/{id}','VisitorLogController@show');
Route::get('/visitorlog/edit/{id}', 'VisitorLogController@edit');
Route::post('/visitorlog/update/{id}', 'VisitorLogController@update');
Route::delete('/visitorlog/delete/{id}', 'VisitorLogController@destroy');
});


//call-log
Route::middleware('teacher.receptionist')->group(function () {
Route::get( '/calllog', 'CallLogController@index' );
Route::get('/calllog/showlist', 'CallLogController@showlist');
Route::get('/calllog/list', 'CallLogController@list');
Route::get('/calllog/add','CallLogController@create');
Route::post('/calllog/add','CallLogController@store');
Route::get('/calllog/show/{id}','CallLogController@show');
Route::get('/calllog/edit/{id}', 'CallLogController@edit');
Route::post('/calllog/update/{id}', 'CallLogController@update');
Route::delete('/calllog/delete/{id}', 'CallLogController@destroy');
});


//call-log
Route::middleware('teacher.receptionist')->group(function () {
Route::get( '/postalrecord', 'PostalRecordController@index' );
Route::get('/postalrecord/showlist', 'PostalRecordController@showlist');
Route::get('/postalrecord/list', 'PostalRecordController@list');
Route::get('/postalrecord/add','PostalRecordController@create');
Route::post('/postalrecord/add','PostalRecordController@store');
Route::get('/postalrecord/show/{id}','PostalRecordController@show');
Route::get('/postalrecord/edit/{id}', 'PostalRecordController@edit');
Route::post('/postalrecord/update/{id}', 'PostalRecordController@update');
Route::delete('/postalrecord/delete/{id}', 'PostalRecordController@destroy');
});

//student details
Route::get( '/student/show/{name}', 'StudentDetailsController@show' );
Route::get( '/student/show/details/{name}', 'StudentDetailsController@showDetails' );
Route::get( '/student/show/relations/{name}', 'StudentDetailsController@showRelations' );
Route::get( '/student/show/siblings/{name}', 'StudentDetailsController@showSiblings' );
Route::get( '/student/show/activity/{name}', 'StudentDetailsController@showActivity' );
Route::get( '/student/show/discipline/{name}', 'StudentDetailsController@showDisciplines' );
Route::get( '/student/show/attendance/{name}', 'StudentDetailsController@showAttendance' );
Route::get( '/student/show/libraryactivity/{name}', 'StudentDetailsController@showBookLent' );
Route::get( '/student/show/medicalHistory/{name}', 'StudentDetailsController@showMedicalHistory' );
Route::get( '/document/get/{name}', 'StudentDetailsController@showDocuments' );

//marks ======== USED THIS =========
// Route::get('/marks/view/{standard_id}', 'MarkController@view' );
// Route::get('/marks/show', 'MarkController@show' );
// Route::get('/marks/viewmark/{standard_id}/{user_id}/{exam_id}/{academic_year_id}', 'MarkController@viewmark' );

// Class-teacher report cards (own streams only — not admin batch/template tools)
// Canonical path is reports/cards. Keep singular report-cards as 301 aliases —
// harnesses and guessed URLs hit /teacher/report-cards and 404 without these.
Route::get('report-cards', function () {
    return redirect()->route('teacher.reports.cards.index', [], 301);
});
Route::get('report-cards/{stdLink}', function (string $stdLink) {
    return redirect()->route('teacher.reports.cards.show', ['stdLink' => $stdLink], 301);
});
Route::get('report-cards/{stdLink}/student/{learner}/preview', function (string $stdLink, string $learner) {
    return redirect()->route('teacher.reports.cards.student.preview', [
        'stdLink' => $stdLink,
        'learner' => $learner,
    ], 301);
});
Route::get('report-cards/{stdLink}/student/{learner}/download', function (string $stdLink, string $learner) {
    return redirect()->route('teacher.reports.cards.student.download', [
        'stdLink' => $stdLink,
        'learner' => $learner,
    ], 301);
});

Route::prefix('reports/cards')->name('teacher.reports.cards.')->group(function () {
    Route::get('/', 'ReportCardsController@index')->name('index');
    Route::get('/{stdLink}', 'ReportCardsController@show')->name('show');
    // Whole-class PDF. Each page is the single-student card above.
    // StudentReportCardService::CLASS_PDF_DIRECT_MAX (12) students download
    // in this request. A larger class is queued; the class page shows status
    // and the finished file.
    Route::get('/{stdLink}/pdf', 'ReportCardsController@downloadClassPdf')->name('class.pdf');
    Route::get('/generations/{generation}/download', 'ReportCardsController@downloadGeneration')
        ->whereNumber('generation')
        ->name('generation.download');
    Route::get('/{stdLink}/student/{learner}/preview', 'ReportCardsController@previewStudent')->name('student.preview');
    Route::get('/{stdLink}/student/{learner}/download', 'ReportCardsController@downloadStudent')->name('student.download');
});

// Class-teacher stream surface (add/rename only — delete/merge stay admin)
Route::prefix('class-streams')->name('teacher.class-stream.')->group(function () {
    Route::get('/', 'ClassStreamController@index')->name('index');
    Route::get('/{section}/create', 'ClassStreamController@create')->name('create');
    Route::post('/{section}', 'ClassStreamController@store')->name('store');
    Route::get('/{section}/edit', 'ClassStreamController@edit')->name('edit');
    Route::put('/{section}', 'ClassStreamController@update')->name('update');
});

// Task 9 Tier 2: release marks to parents (demo-bound numbers only for now).
Route::get('/marks/releases', [\App\Http\Controllers\MarksReleaseController::class, 'index'])->name('teacher.marks.releases.index');
Route::get('/marks/releases/new', [\App\Http\Controllers\MarksReleaseController::class, 'create'])->name('teacher.marks.releases.create');
Route::post('/marks/releases/preview', [\App\Http\Controllers\MarksReleaseController::class, 'preview'])->name('teacher.marks.releases.preview');
Route::post('/marks/releases', [\App\Http\Controllers\MarksReleaseController::class, 'store'])->name('teacher.marks.releases.store');
Route::get('/marks/releases/{release}', [\App\Http\Controllers\MarksReleaseController::class, 'show'])->whereNumber('release')->name('teacher.marks.releases.show');
Route::post('/marks/releases/{release}/cancel', [\App\Http\Controllers\MarksReleaseController::class, 'cancelSchedule'])->whereNumber('release')->name('teacher.marks.releases.cancel');
Route::post('/marks/releases/{release}/schedule', [\App\Http\Controllers\MarksReleaseController::class, 'changeSchedule'])->whereNumber('release')->name('teacher.marks.releases.schedule');
Route::post('/marks/releases/{release}/retry', [\App\Http\Controllers\MarksReleaseController::class, 'retryMessage'])->whereNumber('release')->name('teacher.marks.releases.retry');
// Class teachers review, approve and return marks for their own class.
Route::get('/marks/approvals', [\App\Http\Controllers\Admin\ExamMarksSubmissionController::class, 'index'])->name('teacher.marks.approvals');
Route::get('/marks/approvals/{exam}', [\App\Http\Controllers\Teacher\MarkReviewController::class, 'show'])->name('teacher.marks.approvals.show');
Route::post('/marks/approvals/approve-selected', [\App\Http\Controllers\Admin\ExamMarksSubmissionController::class, 'approveSelected'])->name('teacher.marks.approvals.approve-selected');
Route::post('/marks/approvals/{exam}/approve', [\App\Http\Controllers\Admin\ExamMarksSubmissionController::class, 'approve'])->name('teacher.marks.approvals.approve');
Route::post('/marks/approvals/{exam}/reject', [\App\Http\Controllers\Admin\ExamMarksSubmissionController::class, 'reject'])->name('teacher.marks.approvals.reject');

Route::get('/marks/sheet', 'MarksController@combinedSheet')->name('teacher.marks.sheet');
Route::get('/marks/sheet/download', 'MarksController@downloadCombinedSheet')->name('teacher.marks.sheet.download');

// ========== ADD MARKS FOR UGANDAN SCHOOLS =========

Route::redirect('/exams', '/teacher/exam/marks', 301);

Route::prefix('exam')->group(function () {

    // The marks list is the one Enter marks address. This landing URL follows it.
    Route::redirect('/', '/teacher/exam/marks', 301)->name('teacher.exam.index');

    // List of exams available for this teacher to enter marks
    Route::get('/marks', 'MarksController@teacherExamMarksList')->name('teacher.exam.marks');

    // Class-teacher exam create/edit (PR-B) — register before /{exam}/... wildcards
    // Exam set: a class teacher creates a whole term for the classes they head.
    Route::get('/sets', [\App\Http\Controllers\Admin\ExamSetController::class, 'index'])->name('teacher.exam-sets.index');
    Route::get('/sets/create', [\App\Http\Controllers\Admin\ExamSetController::class, 'create'])->name('teacher.exam-sets.create');
    Route::post('/sets', [\App\Http\Controllers\Admin\ExamSetController::class, 'store'])->name('teacher.exam-sets.store');
    Route::get('/sets/{term}/{type}', [\App\Http\Controllers\Admin\ExamSetController::class, 'show'])->whereNumber('term')->whereNumber('type')->name('teacher.exam-sets.show');
    Route::get('/sets/{batch}', [\App\Http\Controllers\Admin\ExamSetController::class, 'legacyShow'])->whereNumber('batch')->name('teacher.exam-sets.legacy');

    Route::get('/create', 'ExamController@create')->name('teacher.exams.create');
    Route::post('/', 'ExamController@store')->name('teacher.exams.store');
    Route::get('/{exam}/edit', 'ExamController@edit')->name('teacher.exams.edit');
    Route::put('/{exam}', 'ExamController@update')->name('teacher.exams.update');
    Route::delete('/{exam}', 'ExamController@destroy')->name('teacher.exams.destroy');

    // Enter / edit marks for a specific exam
    Route::get('/{exam}/marks/enter', 'MarksController@enterExamMarks')->name('teacher.exam.marks.enter');

    // Download the marks-import spreadsheet template for this exam's roster
    Route::get('/{exam}/marks/template', 'MarksController@downloadTemplate')->name('teacher.exam.marks.template');

    // Save marks
    Route::post('/{exam}/marks/save', 'MarksController@saveExamMarks')->name('teacher.exam.marks.save');

    // The marks entry sheet saves each learner's mark by itself, and shows that mark's history.
    Route::post('/{exam}/marks/learner/{student}', [\App\Http\Controllers\Teacher\MarkEntryController::class, 'save'])->whereNumber('student')->name('teacher.exam.marks.learner.save');
    Route::get('/{exam}/marks/learner/{student}/history', [\App\Http\Controllers\Teacher\MarkEntryController::class, 'history'])->whereNumber('student')->name('teacher.exam.marks.learner.history');

    // Optional: view entered marks for this exam
    Route::get('/{exam}/marks/view', 'MarksController@viewExamMarks')->name('teacher.exam.marks.view');

    // Import marks from a spreadsheet: page, preview (saves nothing), confirm, result. The template is teacher.exam.marks.template above.
    Route::get('/{exam}/marks/import', [\App\Http\Controllers\Teacher\MarksImportController::class, 'importPage'])->name('teacher.exam.marks.import.page');
    Route::post('/{exam}/marks/import/preview', [\App\Http\Controllers\Teacher\MarksImportController::class, 'importPreview'])->name('teacher.exam.marks.import.preview');
    Route::post('/{exam}/marks/import/confirm', [\App\Http\Controllers\Teacher\MarksImportController::class, 'importConfirm'])->name('teacher.exam.marks.import.confirm');
    Route::get('/{exam}/marks/import/result', [\App\Http\Controllers\Teacher\MarksImportController::class, 'importResult'])->name('teacher.exam.marks.import.result');

    // Download combined class marksheet
    Route::get('/{exam}/marksheet', 'MarksController@downloadMarksheet')->name('teacher.exam.marksheet');

    // Download combined (MID + EOT) class marksheet
    Route::get('/class/{stdLink}/combined-marksheet', 'MarksController@combinedMarksheet')->name('teacher.exam.combinedMarksheet');

    // ======edit students marks=======
    Route::get("/{exam}/students/{student}/mark/{marks}/edit", "MarksController@editMark")->name("teacher.student.marks.edit");

    Route::patch('/{exam}/students/{student}/mark', "MarksController@updateMark")
    ->name('teacher.marks.update');
    Route::post('/{exam}/submit', 'MarksController@submitMarks')->name('teacher.exam.marks.submit');
});
//class wall

//page
Route::get( '/classwall/page/list', 'PagesController@list' );
Route::get( '/classwall/pages', 'PagesController@index' );

Route::get( '/classwall/page/showList/{id}', 'PagesController@showList' );
Route::get( '/classwall/page/show/{id}', 'PagesController@show' );

Route::post( '/classwall/page/follow/{id}', 'PageDetailsController@follow' );
Route::post( '/classwall/page/like/{id}', 'PageDetailsController@like' );
Route::post( '/classwall/page/dislike/{id}', 'PageDetailsController@dislike' );

//post
Route::get( '/classwall/post/list', 'PostsController@indexList' );
Route::get( '/classwall/posts', 'PostsController@index' );

Route::get( '/classwall/post/showList/{id}', 'PostsController@showList' );
Route::get( '/classwall/post/show/{id}', 'PostsController@show' );
Route::get( '/classwall/post/edit/commentList/{comment_id}', 'PostsController@editCommentList' );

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

//student leave
Route::group(['middleware' => ['designation:student_leave_checker']], function () {
    Route::get('/studentLeave/list/{status}','StudentLeaveController@indexList');
    Route::get('/studentLeaves','StudentLeaveController@index');

    //approve
    Route::get('/studentLeave/approve/list/{id}', 'StudentLeaveController@list');
    Route::get('/studentLeave/approve/{id}', 'StudentLeaveController@approveCreate');
    Route::post('/studentLeave/approve/{id}', 'StudentLeaveController@approveStore');

    //reject
    Route::get('/studentLeave/reject/{id}', 'StudentLeaveController@rejectCreate');
    Route::post('/studentLeave/reject/{id}', 'StudentLeaveController@rejectStore');
});


//noticeboard
    //index
    Route::get( '/notice/show/list', 'NoticeBoardController@list' );
    Route::get( '/notice/list', 'NoticeBoardController@classes' );
    Route::get( '/notices', 'NoticeBoardController@index' )->name('teacher.notices.index');


 


// Library activity — redirect to library module
Route::get('/libraryactivity', function () {
    return redirect('/library/books/index');
});

//Feed
Route::get('/feeds', 'FeedController@index');

