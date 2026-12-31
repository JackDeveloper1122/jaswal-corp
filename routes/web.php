<?php

// GC Controllers
use App\Http\Controllers\Architect\DashboardController as ArchitectDashboardController;
use App\Http\Controllers\Architect\DrawingDocumentController as ArchitectDrawingDocumentController;
use App\Http\Controllers\Architect\RFIController as ArchitectRFIController;
use App\Http\Controllers\Architect\SearchController as ArchitectSearchController;
use App\Http\Controllers\Architect\SubmittalController as ArchitectSubmittalController;
use App\Http\Controllers\ChangeOrderDiscussionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\gc\ApplicationPaymentController as GCAopController;
use App\Http\Controllers\gc\ChangeOrderController as GCChangeOrderController;
use App\Http\Controllers\gc\ComplianceController as GCComplianceController;
use App\Http\Controllers\gc\DashboardController;
use App\Http\Controllers\gc\DrawingDocumentController as GCDrawingDocumentController;
use App\Http\Controllers\gc\ProjectBudgetSubItemController as GCBudgetSubItemController;
use App\Http\Controllers\gc\ProjectController as GCProjectController;
use App\Http\Controllers\gc\RFIController as GCRFIController;
use App\Http\Controllers\gc\RoleController;
use App\Http\Controllers\gc\SearchController as GCSearchController;
use App\Http\Controllers\gc\SubmittalController as GCSubmittalController;
// Subcontractor Controllers
use App\Http\Controllers\gc\UserController as GCUserController;
use App\Http\Controllers\Owner\ApplicationPaymentController as OwnerAopController;
use App\Http\Controllers\Owner\ChangeOrderController as OwnerChangeOrderController;
use App\Http\Controllers\Owner\DashboardController as OwnerDashboardController;
use App\Http\Controllers\Owner\DrawingDocumentController as OwnerDrawingDocumentController;
use App\Http\Controllers\Owner\ProjectController as OwnerProjectController;
// Owner Controllers
use App\Http\Controllers\Owner\RFIController as OwnerRFIController;
use App\Http\Controllers\Owner\SearchController as OwnerSearchController;
use App\Http\Controllers\Owner\SubmittalController as OwnerSubmittalController;
use App\Http\Controllers\PaymentApplicationDiscussionController;
use App\Http\Controllers\Staff\ApplicationPaymentController as StaffAopController;
use App\Http\Controllers\Staff\ChangeOrderController as StaffChangeOrderController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use App\Http\Controllers\Staff\DrawingDocumentController as StaffDrawingDocumentController;
use App\Http\Controllers\Staff\RFIController as StaffRFIController;
use App\Http\Controllers\Staff\SearchController as StaffSearchController;
use App\Http\Controllers\Staff\SubmittalController as StaffSubmittalController;
use App\Http\Controllers\Subcontractor\ApplicationPaymentController as SubAopController;
use App\Http\Controllers\Subcontractor\ChangeOrderController as SubChangeOrderController;
// Staff Controllers
use App\Http\Controllers\Subcontractor\ComplianceController as SubComplianceController;
use App\Http\Controllers\Subcontractor\DashboardController as SubDashboardController;
use App\Http\Controllers\Subcontractor\DrawingDocumentController as SubDrawingDocumentController;
use App\Http\Controllers\Subcontractor\ProjectBudgetSubItemController as SubBudgetSubItemController;
use App\Http\Controllers\Subcontractor\ProjectController as SubProjectController;
// All Users Routes
use App\Http\Controllers\Subcontractor\RFIController as SubRFIController;
use App\Http\Controllers\Subcontractor\SearchController as SubSearchController;
use App\Http\Controllers\Subcontractor\SubmittalController as SubSubmittalController;
use App\Support\RoleRedirect;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect(RoleRedirect::dashboardUrl(auth()->user()));
    }

    return view('auth.login');
});

// Accounts are created by the GC (or by invite), never by public sign-up.
Auth::routes(['register' => false]);

// Uploaded images (project covers, profile photos) and change order files
Route::middleware('auth')->get('/media/{path}', [App\Http\Controllers\MediaController::class, 'show'])
    ->where('path', '.*')->name('media');

// Progress photos, shared by every role
Route::middleware('auth')->controller(App\Http\Controllers\ProgressPhotoController::class)
    ->prefix('progress-photos')->name('progress-photos.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{photo}/image', 'image')->name('image');
        Route::delete('/{photo}', 'destroy')->name('destroy');
    });

Route::get('/invite/{token}', [App\Http\Controllers\Auth\InvitationController::class, 'accept'])->name('invite.accept');
Route::post('/invite/{token}', [App\Http\Controllers\Auth\InvitationController::class, 'store'])->name('invite.store');

/*|------------------------------------------------------------------------
| Change Order Discussion Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {
    Route::get('change-orders/{changeOrder}/discussion', [ChangeOrderDiscussionController::class, 'show'])
        ->name('change-orders.discussion.show');

    Route::post('change-orders/{changeOrder}/discussion/reply', [ChangeOrderDiscussionController::class, 'storeReply'])
        ->name('change-orders.discussion.reply');

    Route::get('change-orders/discussion/attachment/{attachment}', [ChangeOrderDiscussionController::class, 'downloadAttachment'])
        ->name('change-orders.discussion.download');

    Route::post('change-orders/{changeOrder}/discussion/approve', [ChangeOrderDiscussionController::class, 'approve'])
        ->name('change-orders.discussion.approve');

    Route::post('change-orders/{changeOrder}/discussion/reject', [ChangeOrderDiscussionController::class, 'reject'])
        ->name('change-orders.discussion.reject');
});

/*|------------------------------------------------------------------------
| Notification Routes (role-agnostic — works for any authenticated user)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::get('/{id}/open', [NotificationController::class, 'open'])->name('open');
    Route::post('/mark-all-read', [NotificationController::class, 'markAllRead'])->name('mark-all-read');
});

/*|------------------------------------------------------------------------
| Push Subscription Routes (role-agnostic — browser Web Push opt-in)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->prefix('push-subscriptions')->name('push-subscriptions.')->group(function () {
    Route::post('/', [PushSubscriptionController::class, 'store'])->name('store');
    Route::delete('/', [PushSubscriptionController::class, 'destroy'])->name('destroy');
});

/*|------------------------------------------------------------------------
| Profile Routes (role-agnostic — works for any authenticated user)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->prefix('profile')->name('profile.')->group(function () {
    Route::get('/', [ProfileController::class, 'edit'])->name('edit');
    Route::put('/', [ProfileController::class, 'update'])->name('update');
    Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password.update');
    Route::post('/photo', [ProfileController::class, 'updatePhoto'])->name('photo.update');
});

/*|------------------------------------------------------------------------
| Payment Application Discussion Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {
    Route::get('payment-applications/{application}/discussion', [PaymentApplicationDiscussionController::class, 'show'])
        ->name('payment-applications.discussion.show');

    Route::post('payment-applications/{application}/discussion/reply', [PaymentApplicationDiscussionController::class, 'storeReply'])
        ->name('payment-applications.discussion.reply');

    Route::get('payment-applications/discussion/attachment/{attachment}', [PaymentApplicationDiscussionController::class, 'downloadAttachment'])
        ->name('payment-applications.discussion.download');

    Route::get('payment-applications/{application}/supporting-document', [PaymentApplicationDiscussionController::class, 'supportingDocument'])
        ->name('payment-applications.supporting-document');
});

/*
|--------------------------------------------------------------------------
| General Contractor (GC) Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'user-access:gc'])->prefix('gc')->name('gc.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', [GCSearchController::class, 'search'])->name('search');

    // Users Management
    Route::controller(GCUserController::class)->prefix('users')->name('users.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/create', 'store')->name('store');
        Route::get('/{user}/edit', 'edit')->name('edit');
        Route::put('/{user}/edit', 'update')->name('update');
        Route::post('/{user}/toggle-status', 'toggleStatus')->name('toggle-status');
        Route::get('/{user}/projects', 'projects')->name('projects');
        Route::post('/{user}/revoke-project', 'revokeProject')->name('revoke-project');
    });

    // Projects & Budget Management
    Route::controller(GCProjectController::class)->prefix('projects')->name('projects.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/create', 'store')->name('store');
        Route::get('/details/{project}', 'show')->name('show');
        Route::delete('/{project}', 'destroy')->name('destroy');
        Route::get('/projects/{project}/vendor/{vendor}', 'vendorDetails')->name('vendor.details');
        Route::get('/projects/{project}/vendor/{vendor}/export', 'exportVendorStatement')->name('vendor.export');
        Route::put('/projects/{project}/vendor/{vendor}/contract-date', 'updateVendorContractDate')->name('vendor.contract-date');
        Route::post('/{project}/budget/vendors', 'storeVendorQuick')->name('budget.vendors.store');
        Route::post('/budget/{budget}/update-row', 'updateBudgetRow')->name('budget.update-row');
        Route::post('/{project}/budget/store', 'storeBudgetItem')->name('budget.store');
        Route::delete('/budget/{budget}', 'destroyBudgetItem')->name('budget.destroy');
        Route::post('/budget/sub-items/{subItem}/approve', 'approveBudgetSubItem')->name('budget.sub-items.approve');
        Route::post('/budget/sub-items/{subItem}/reject', 'rejectBudgetSubItem')->name('budget.sub-items.reject');
        Route::post('/budget/{budget}/sub-items', [GCBudgetSubItemController::class, 'store'])->name('budget.sub-items.store');
        Route::delete('/budget/{budget}/sub-items', [GCBudgetSubItemController::class, 'destroy'])->name('budget.sub-items.destroy');
        Route::put('/{project}/settings', 'updateSettings')->name('settings.update');
        Route::put('/{project}/staff', 'updateStaff')->name('staff.update');
        Route::put('/{project}/architects', 'updateArchitects')->name('architects.update');
        Route::post('/{project}/owners', 'storeOwner')->name('owners.store');
        Route::put('/owners/{team}', 'updateOwner')->name('owners.update');
        Route::delete('/owners/{team}', 'destroyOwner')->name('owners.destroy');
    });

    // Change Orders
    Route::controller(GCChangeOrderController::class)->prefix('change-orders')->name('change-orders.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('{changeOrder}/approve', 'approve')->name('approve');
        Route::post('reject/{changeOrder}', 'reject')->name('reject');
        Route::post('{changeOrder}/update-access', 'updateAccess')->name('update-access');
    });

    // Payment Applications (Subcontractor Submissions & Owner Billing)
    Route::controller(GCAopController::class)->prefix('aop')->name('aop.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/bill-owner', 'billOwnerIndex')->name('bill-owner');
        Route::get('/bill-owner/{project}', 'createOwner')->name('create-owner');
        Route::post('/bill-owner/{project}', 'saveOwner')->name('save-owner');
        Route::post('/{application}/upload-signed-owner', 'uploadSignedOwner')->name('upload-signed-owner');
        Route::get('/{application}', 'show')->name('show');
        Route::get('/{application}/pdf-editor', 'viewPdfInEditor')->name('pdf-editor');
        Route::get('/{application}/download-pdf', 'downloadPdf')->name('download-pdf');

        // Approvals & Workflow Actions
        Route::post('/{application}/approve', 'approve')->name('approve');
        Route::post('/{application}/reject', 'reject')->name('reject');
        Route::post('/{application}/under-review', 'markUnderReview')->name('under-review');
        Route::post('/{application}/mark-under-review', 'markUnderReview')->name('mark-under-review');
        Route::post('/{application}/mark-paid', 'markAsPaid')->name('mark-paid');

        // Filtering & Summary API
        Route::get('/filter/status/{status}', 'filterByStatus')->name('filter-status');
        Route::get('/filter/project/{projectId}', 'filterByProject')->name('filter-project');
        Route::get('/api/summary', 'getSummary')->name('summary');
    });

    // Compliance Document Management
    Route::controller(GCComplianceController::class)->prefix('compliance')->name('compliance.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/request', 'requestDocument')->name('request');
        Route::post('/{compliance}/approve', 'approve')->name('approve');
        Route::post('/{compliance}/reject', 'reject')->name('reject');
        Route::get('/{compliance}/download', 'download')->name('download');
        Route::get('/{compliance}/view', 'view')->name('view');
    });

    // RFIs
    Route::controller(GCRFIController::class)->prefix('rfis')->name('rfis.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{rfi}', 'show')->name('show');
        Route::post('/{rfi}/reply', 'storeReply')->name('reply');
        Route::post('/{rfi}/route', 'routeUsers')->name('route');
        Route::post('/{rfi}/approve', 'approve')->name('approve');
        Route::post('/{rfi}/reject', 'reject')->name('reject');
        Route::get('/attachment/{attachment}/download', 'downloadAttachment')->name('download-attachment');
    });

    // Submittals
    Route::controller(GCSubmittalController::class)->prefix('submittals')->name('submittals.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{submittal}', 'show')->name('show');
        Route::post('/{submittal}/reply', 'storeReply')->name('reply');
        Route::post('/{submittal}/route', 'routeUsers')->name('route');
        Route::get('/attachment/{attachment}/download', 'downloadAttachment')->name('download-attachment');
    });

    // Drawing Documents
    Route::controller(GCDrawingDocumentController::class)->prefix('drawing-documents')->name('drawing-documents.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::post('/{drawingDocument}/route', 'routeUsers')->name('route');
        Route::get('/attachment/{drawingDocument}/download', 'downloadAttachment')->name('download-attachment');
    });

    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    Route::post('/roles', [RoleController::class, 'storeRole'])->name('roles.store');
    Route::put('/roles/{role}', [RoleController::class, 'updateRole'])->name('roles.update');
    Route::delete('/roles/{role}', [RoleController::class, 'destroyRole'])->name('roles.destroy');
    Route::get('/permissions', [RoleController::class, 'permissionsIndex'])->name('permissions.index');
    Route::post('/permissions', [RoleController::class, 'storePermission'])->name('permissions.store');
    Route::delete('/permissions/{permission}', [RoleController::class, 'destroyPermission'])->name('permissions.destroy');
    Route::post('/users/{user}/assign-roles', [RoleController::class, 'assignUserRole'])->name('users.assign-roles');

    Route::get('/settings/email-signature', [App\Http\Controllers\gc\EmailSignatureController::class, 'edit'])->name('settings.email-signature.edit');
    Route::put('/settings/email-signature', [App\Http\Controllers\gc\EmailSignatureController::class, 'update'])->name('settings.email-signature.update');
});

/*
|--------------------------------------------------------------------------
| Subcontractor Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'user-access:sub-contractor'])->prefix('sub-contractor')->name('sub-contractor.')->group(function () {

    Route::get('/dashboard', [SubDashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', [SubSearchController::class, 'search'])->name('search');

    Route::controller(SubProjectController::class)->prefix('projects')->name('projects.')->group(function () {
        Route::get('/my-projects', 'index')->name('index');
        Route::get('/{project}', 'show')->name('show');
    });

    Route::controller(SubBudgetSubItemController::class)->prefix('budget/{budget}/sub-items')->name('budget.sub-items.')->group(function () {
        Route::post('/', 'store')->name('store');
        Route::delete('/', 'destroy')->name('destroy');
    });

    Route::controller(SubAopController::class)->prefix('aop')->name('aop.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/project/{project}', 'createForProject')->name('create');
        Route::post('/submit', 'submit')->name('submit');
        Route::get('/{application}/edit', 'edit')->name('edit');
        Route::post('/{application}/resubmit', 'resubmit')->name('resubmit');
        Route::get('/{application}/preview', 'preview')->name('preview');
        Route::post('/{application}/upload-signed', 'uploadSigned')->name('upload-signed');
        Route::get('/{application}/view-pdf', 'viewPdf')->name('view-pdf');
        Route::get('/{application}/download', 'downloadPdf')->name('download');
    });

    Route::controller(SubComplianceController::class)->prefix('compliance')->name('compliance.')->group(function () {
        Route::get('/', 'compliance')->name('index');
        Route::post('/upload', 'store')->name('store');
        Route::get('/{compliance}/file', 'file')->name('file');
        Route::post('/update/{compliance}', 'update')->name('update');
        Route::delete('/delete/{compliance}', 'destroy')->name('destroy');
    });

    Route::controller(SubChangeOrderController::class)->prefix('change-orders')->name('change-orders.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/request', 'store')->name('store');
    });

    Route::controller(SubRFIController::class)->prefix('rfis')->name('rfis.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{rfi}', 'show')->name('show');
        Route::get('/attachment/{attachment}/download', 'downloadAttachment')->name('download-attachment');
        Route::post('/{rfi}/reply', 'storeReply')->name('reply');
    });

    Route::controller(SubSubmittalController::class)->prefix('submittals')->name('submittals.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{submittal}', 'show')->name('show');
        Route::get('/attachment/{attachment}/download', 'downloadAttachment')->name('download-attachment');
        Route::post('/{submittal}/reply', 'storeReply')->name('reply');
    });

    Route::controller(SubDrawingDocumentController::class)->prefix('drawing-documents')->name('drawing-documents.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/attachment/{drawingDocument}/download', 'downloadAttachment')->name('download-attachment');
    });
});

/*
|--------------------------------------------------------------------------
| Owner Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'user-access:owner'])->prefix('owner')->name('owner.')->group(function () {

    Route::get('/dashboard', [OwnerDashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', [OwnerSearchController::class, 'search'])->name('search');

    // Projects
    Route::controller(OwnerProjectController::class)->prefix('projects')->name('projects.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{project}', 'show')->name('show');
    });

    // Change Orders
    Route::controller(OwnerChangeOrderController::class)->prefix('change-orders')->name('change-orders.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/request', 'store')->name('store');
        Route::post('/{changeOrder}/approve', 'approve')->name('approve');
        Route::post('/{changeOrder}/reject', 'reject')->name('reject');
    });

    // Owner Payment Application Review
    Route::controller(OwnerAopController::class)->prefix('aop')->name('aop.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{application}', 'show')->name('show');
        Route::get('/{application}/view-pdf', 'viewPdf')->name('view-pdf');
        Route::get('/{application}/download', 'downloadPdf')->name('download-pdf');
        Route::post('/{application}/approve', 'approve')->name('approve');
        Route::post('/{application}/reject', 'reject')->name('reject');
    });

    Route::controller(OwnerRFIController::class)->prefix('rfis')->name('rfis.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{rfi}', 'show')->name('show');
        Route::post('/{rfi}/reply', 'storeReply')->name('reply');
        Route::get('/attachment/{attachment}/download', 'downloadAttachment')->name('download-attachment');
    });

    Route::controller(OwnerSubmittalController::class)->prefix('submittals')->name('submittals.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{submittal}', 'show')->name('show');
        Route::post('/{submittal}/reply', 'storeReply')->name('reply');
        Route::get('/attachment/{attachment}/download', 'downloadAttachment')->name('download-attachment');
    });

    Route::controller(OwnerDrawingDocumentController::class)->prefix('drawing-documents')->name('drawing-documents.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/attachment/{drawingDocument}/download', 'downloadAttachment')->name('download-attachment');
    });
});

/*
|--------------------------------------------------------------------------
| Staff Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'user-access:staff'])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/dashboard', [StaffDashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', [StaffSearchController::class, 'search'])->name('search');


    Route::controller(StaffChangeOrderController::class)
        ->prefix('change-orders')
        ->name('change-orders.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{changeOrder}', 'show')->name('show');
            Route::post('/{changeOrder}/approve', 'approve')->name('approve');
            Route::post('/{changeOrder}/reject', 'reject')->name('reject');
        });

    Route::controller(StaffAopController::class)
        ->prefix('aop')
        ->name('aop.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{application}/view-pdf', 'viewPdf')->name('view-pdf');
            Route::get('/{application}/download-pdf', 'downloadPdf')->name('download-pdf');
            Route::post('/{application}/approve', 'approve')->name('approve');
            Route::post('/{application}/reject', 'reject')->name('reject');
            Route::post('/{application}/mark-under-review', 'markUnderReview')->name('mark-under-review');
            Route::post('/{application}/mark-paid', 'markAsPaid')->name('mark-paid');
        });


    Route::controller(StaffRFIController::class)
        ->prefix('rfis')
        ->name('rfis.')
        ->middleware(['permission:rfis.manage-all'])
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('/{rfi}', 'show')->name('show');
            Route::post('/{rfi}/reply', 'storeReply')->name('reply');
            Route::post('/{rfi}/route', 'routeUsers')->name('route');
            Route::get('/attachment/{attachment}/download', 'downloadAttachment')->name('download-attachment');
        });


    Route::controller(StaffSubmittalController::class)
        ->prefix('submittals')
        ->name('submittals.')
        ->middleware(['permission:submittals.manage-all'])
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('/{submittal}', 'show')->name('show');
            Route::post('/{submittal}/reply', 'storeReply')->name('reply');
            Route::post('/{submittal}/route', 'routeUsers')->name('route');
            Route::get('/attachment/{attachment}/download', 'downloadAttachment')->name('download-attachment');
        });

    Route::controller(StaffDrawingDocumentController::class)
        ->prefix('drawing-documents')
        ->name('drawing-documents.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::post('/{drawingDocument}/route', 'routeUsers')->name('route');
            Route::get('/attachment/{drawingDocument}/download', 'downloadAttachment')->name('download-attachment');
        });
});

/*
|--------------------------------------------------------------------------
| Architect Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'user-access:architect'])->prefix('architect')->name('architect.')->group(function () {
    Route::get('/dashboard', [ArchitectDashboardController::class, 'index'])->name('home');
    Route::get('/search', [ArchitectSearchController::class, 'search'])->name('search');

    Route::controller(ArchitectRFIController::class)->prefix('rfis')->name('rfis.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{rfi}', 'show')->name('show');
        Route::post('/{rfi}/reply', 'storeReply')->name('reply');
        Route::get('/attachment/{attachment}/download', 'downloadAttachment')->name('download-attachment');
    });

    Route::controller(ArchitectSubmittalController::class)->prefix('submittals')->name('submittals.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{submittal}', 'show')->name('show');
        Route::post('/{submittal}/reply', 'storeReply')->name('reply');
        Route::get('/attachment/{attachment}/download', 'downloadAttachment')->name('download-attachment');
    });

    Route::controller(ArchitectDrawingDocumentController::class)->prefix('drawing-documents')->name('drawing-documents.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/attachment/{drawingDocument}/download', 'downloadAttachment')->name('download-attachment');
    });
});
