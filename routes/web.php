<?php

use App\Http\Controllers\Admin\AdminApiTokenController;
use App\Http\Controllers\Admin\AdminAppNotificationsController;
use App\Http\Controllers\Admin\AdminAuditController;
use App\Http\Controllers\Admin\AdminBackupController;
use App\Http\Controllers\Admin\AdminBantaranSungaiController;
use App\Http\Controllers\Admin\AdminDeletedUsersController;
use App\Http\Controllers\Admin\AdminFcmNotificationController;
use App\Http\Controllers\Admin\AdminHealthStatusController;
use App\Http\Controllers\Admin\AdminKawasanKumuhController;
use App\Http\Controllers\Admin\AdminLoginHistoryController;
use App\Http\Controllers\Admin\AdminPermissionController;
use App\Http\Controllers\Admin\AdminPermissionRoleController;
use App\Http\Controllers\Admin\AdminPersonalisationController;
use App\Http\Controllers\Admin\AdminRoleController;
use App\Http\Controllers\Admin\AdminSessionController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\Admin\AdminSetupRtlhController;
use App\Http\Controllers\Admin\AdminSetupVerifController;
use App\Http\Controllers\Admin\AdminSetupWilayahController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AdminUsersVerificationController;
use App\Http\Controllers\Admin\Cms\AdminGalleryController;
use App\Http\Controllers\Admin\Cms\AdminPostController;
use App\Http\Controllers\Admin\Cms\AdminSyaratController;
use App\Http\Controllers\Admin\Cms\AdminVideoController;
use App\Http\Controllers\Admin\ImpersonationController;
use App\Http\Controllers\Auth\ForcePasswordChangeController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Gis\WebGisController;
use App\Http\Controllers\Notifications\AppNotificationController;
use App\Http\Controllers\Notifications\AppNotificationPageController;
use App\Http\Controllers\Notifications\FcmTokenController;
use App\Http\Controllers\Pages\ChartsController;
use App\Http\Controllers\Pages\DashboardController;
use App\Http\Controllers\Pages\PageController;
use App\Http\Controllers\Public\PublicPortalController;
use App\Http\Controllers\Rtlh\RtlhArchive2017Controller;
use App\Http\Controllers\Rtlh\RtlhController;
use App\Http\Controllers\Rtlh\RtlhImportController;
use App\Http\Controllers\Rtlh\RtlhMediaController;
use App\Http\Controllers\Rtlh\RtlhVerifController;
use App\Http\Controllers\TypesenseController;
use App\Http\Controllers\User\BrowserSessionController;
use App\Http\Controllers\User\UserAccountController;
use App\Http\Controllers\WilayahLookupController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicPortalController::class, 'home'])->name('home');
Route::get('/cekbantuan', [PublicPortalController::class, 'cekBantuan'])->name('public.cekbantuan');
Route::get('/cek-dtsen', [PublicPortalController::class, 'cekDtsen'])->name('public.cek-dtsen');
Route::match(['get', 'post'], '/check-status', [PublicPortalController::class, 'checkStatus'])
    ->middleware('throttle:10,1')
    ->name('public.check-status');
Route::get('/panduan', [PublicPortalController::class, 'panduan'])->name('public.panduan');
Route::get('/sarat-dan-kententuan', [PublicPortalController::class, 'syaratKetentuan'])->name('public.syarat-ketentuan');
Route::get('/syarat-ketentuan', [PublicPortalController::class, 'syaratKetentuan'])->name('public.syarat-ketentuan.alias');
Route::get('/gallery', [PublicPortalController::class, 'gallery'])->name('public.gallery');
Route::get('/video', [PublicPortalController::class, 'video'])->name('public.video');
Route::get('/post/{post}', [PublicPortalController::class, 'post'])->name('public.post');
Route::get('/media/rtlh/{rtlh}/foto', [RtlhMediaController::class, 'signedFoto'])
    ->middleware('signed')
    ->name('api.media.rtlh-foto');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');
Route::get('/firebase-messaging-sw.js', [FcmTokenController::class, 'serviceWorker'])->name('fcm.sw');

require __DIR__.'/auth.php';

// Authenticated Routes
Route::middleware(['web', 'auth', 'auth.session'])->group(function () {
    // Logout Route
    Route::post('logout', [LogoutController::class, 'destroy'])->name('logout');

    Route::middleware([
        'account.locked',
        'account.disabled',
        'account.verified',
        'force.password.change',
        'password.expired',
    ])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/filter-chart', [DashboardController::class, 'filterChart'])->name('dashboard.filter-chart');
        Route::get('/wilayah/kelurahan/{districtId}', [WilayahLookupController::class, 'kelurahan'])->name('wilayah.kelurahan');
        Route::post('/simpan-token', [FcmTokenController::class, 'store'])->name('fcm.token.store');
        Route::delete('/hapus-token', [FcmTokenController::class, 'destroy'])->name('fcm.token.destroy');
        Route::get('/notification', [FcmTokenController::class, 'recent'])->name('fcm.notifications.recent');

        // Inti RTLH & Arsip 2017 Routes (rute statis didaftarkan sebelum parameter {rtlh})
        Route::prefix('rtlh')
            ->name('rtlh.')
            ->group(function () {
                Route::get('/', [RtlhController::class, 'index'])->name('index');
                Route::get('/create', [RtlhController::class, 'create'])->name('create');
                Route::post('/', [RtlhController::class, 'store'])->name('store');
                Route::get('/check-nik/{nik}', [RtlhController::class, 'checkNik'])->name('check-nik');
                Route::post('/validate-step', [RtlhController::class, 'validateStep'])->name('validate-step');

                Route::get('/export/excel', [RtlhController::class, 'exportExcel'])->name('export.excel');
                Route::get('/export/json', [RtlhController::class, 'exportJson'])->name('export.json');

                Route::prefix('import')
                    ->name('import.')
                    ->controller(RtlhImportController::class)
                    ->group(function () {
                        Route::get('/', 'index')->name('index');
                        Route::post('/', 'store')->name('store');
                        Route::get('/{batchId}/status', 'status')->name('status');
                    });

                Route::prefix('archive-2017')
                    ->name('archive2017.')
                    ->controller(RtlhArchive2017Controller::class)
                    ->group(function () {
                        Route::get('/', 'index')->name('index');
                        Route::get('/export', 'export')->name('export');
                        Route::get('/{archive}', 'show')->name('show');
                    });

                Route::get('/{rtlh}', [RtlhController::class, 'show'])->name('show');
                Route::get('/{rtlh}/edit', [RtlhController::class, 'edit'])->name('edit');
                Route::put('/{rtlh}', [RtlhController::class, 'update'])->name('update');
                Route::delete('/{rtlh}', [RtlhController::class, 'destroy'])->name('destroy');
                Route::post('/{rtlh}/catatan', [RtlhController::class, 'storeCatatan'])->name('catatan.store');
                Route::patch('/{rtlh}/realisasi', [RtlhController::class, 'updateRealisasi'])->name('realisasi.update');
                Route::get('/{rtlh}/verif', [RtlhVerifController::class, 'show'])->name('verif.show');
                Route::post('/{rtlh}/verif', [RtlhVerifController::class, 'store'])->name('verif.store');
                Route::post('/{rtlh}/verif/validate-step', [RtlhVerifController::class, 'validateStep'])->name('verif.validate-step');
                Route::delete('/{rtlh}/verif', [RtlhVerifController::class, 'cancel'])->name('verif.cancel');
                Route::get('/{rtlh}/media/foto', [RtlhMediaController::class, 'foto'])->name('media.foto');
                Route::get('/{rtlh}/media/verif/{file}', [RtlhMediaController::class, 'verifFile'])->name('media.verif');
            });

        // WebGIS RTLH & Layer GeoJSON Banjarmasin
        Route::prefix('webgis')
            ->name('webgis.')
            ->controller(WebGisController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/map-rtlh', 'rtlhPoints')->name('map.rtlh');
                Route::get('/map-realisasi', 'realisasiPoints')->name('map.realisasi');
                Route::get('/geojson/{layer}', 'geojsonLayer')->name('geojson');
            });

        // Notification
        if (config('guacpanel.notifications.enabled')) {
            // Notifications (Page)
            Route::get('/notifications/all', [AppNotificationPageController::class, 'index'])
                ->name('notifications.index')
                ->middleware('permission:view-notifications|manage-notifications');

            // Notifications (API).
            Route::prefix('notifications')->group(function () {
                // List payload used by dropdown + page reconciliation
                Route::get('/', [AppNotificationController::class, 'index'])->middleware(
                    'permission:view-notifications|manage-notifications',
                );

                // Edit actions
                Route::post('/read-all', [AppNotificationController::class, 'markAllRead'])->middleware(
                    'permission:edit-notifications|manage-notifications',
                );

                Route::post('/dismiss-all', [AppNotificationController::class, 'dismissAll'])->middleware(
                    'permission:edit-notifications|manage-notifications',
                );

                Route::post('/{notification}/read', [AppNotificationController::class, 'markRead'])->middleware(
                    'permission:edit-notifications|manage-notifications',
                );

                Route::post('/{notification}/unread', [AppNotificationController::class, 'markUnread'])->middleware(
                    'permission:edit-notifications|manage-notifications',
                );

                Route::post('/{notification}/dismiss', [AppNotificationController::class, 'dismiss'])->middleware(
                    'permission:edit-notifications|manage-notifications',
                );

                Route::post('/{notification}/undismiss', [AppNotificationController::class, 'undismiss'])->middleware(
                    'permission:edit-notifications|manage-notifications',
                );

                // Bulk (edit OR delete OR manage)
                Route::post('/bulk', [AppNotificationController::class, 'bulk'])->middleware(
                    'permission:edit-notifications|delete-notifications|manage-notifications',
                );

                // Delete (delete OR manage)
                Route::delete('/{notification}', [AppNotificationController::class, 'destroy'])->middleware(
                    'permission:delete-notifications|manage-notifications',
                );
            });
        }

        // User Account Management Routes
        Route::prefix('user')
            ->name('user.')
            ->group(function () {
                // Force Password Change Routes
                Route::controller(ForcePasswordChangeController::class)
                    ->prefix('password')
                    ->name('password.')
                    ->group(function () {
                        Route::get('change', 'edit')->name('change')->withoutMiddleware('force.password.change');
                        Route::post('change', 'update')
                            ->name('change.update')
                            ->withoutMiddleware('force.password.change');
                    });

                // 2FA Routes
                Route::get('two-factor-authentication', [
                    UserAccountController::class,
                    'indexTwoFactorAuthentication',
                ])->name('two.factor');

                // Password Expired Routes
                Route::controller(UserAccountController::class)->group(function () {
                    Route::get('password-expired', 'indexPasswordExpired')
                        ->name('password.expired')
                        ->withoutMiddleware('password.expired');
                    Route::post('password-expired', 'updateExpiredPassword')
                        ->name('password.expired.update')
                        ->withoutMiddleware('password.expired');
                });

                // User Account Routes
                Route::prefix('account')->group(function () {
                    Route::controller(UserAccountController::class)->group(function () {
                        Route::get('/', 'index')->name('index');
                        Route::post('photo', 'updatePhoto')->name('photo.update');
                        Route::delete('photo', 'destroyPhoto')->name('photo.destroy');
                        Route::post('deactivate', 'deactivateAccount')->name('deactivate');
                        Route::post('delete', 'deleteAccount')->name('delete');
                    });

                    // Browser Session Routes
                    Route::controller(BrowserSessionController::class)->group(function () {
                        Route::get('sessions', 'index')->name('session.index');
                        Route::post('sessions/logout', 'logoutOtherDevices')->name('session.logout');
                        Route::delete('sessions/{sessionId}', 'destroySession')->name('session.destroy');
                    });
                });
            });

        // Chart Routes
        Route::get('charts', [ChartsController::class, 'index'])->name('chart.index');

        // Protected Routes requiring 2FA
        Route::middleware(['require.two.factor'])->group(function () {
            // Admin Routes
            Route::prefix('admin')
                ->name('admin.')
                ->group(function () {
                    // Settings Routes
                    Route::prefix('settings')
                        ->name('setting.')
                        ->group(function () {
                            Route::controller(AdminSettingController::class)->group(function () {
                                Route::get('/', 'index')->name('index');
                                Route::get('/show', 'show')->name('show');
                                Route::post('/update', 'update')->name('update');
                            });
                        });

                    // External API Token Management Routes
                    Route::prefix('api-tokens')
                        ->name('api-tokens.')
                        ->controller(AdminApiTokenController::class)
                        ->group(function () {
                            Route::get('/', 'index')->name('index');
                            Route::post('/', 'store')->name('store');
                            Route::delete('/{token}', 'destroy')->name('destroy');
                        });

                    // User Management Routes
                    Route::prefix('users')
                        ->name('user.')
                        ->group(function () {
                            Route::prefix('verification')
                                ->name('verification.')
                                ->group(function () {
                                    Route::controller(AdminUsersVerificationController::class)->group(function () {
                                        Route::post('/toggle/{user}', 'toggle')->name('toggle');
                                        Route::post('/send/{user}', 'send')->name('send');
                                    });
                                });

                            Route::prefix('deleted')
                                ->name('deleted.')
                                ->group(function () {
                                    Route::controller(AdminDeletedUsersController::class)->group(function () {
                                        Route::get('/', 'index')->name('index');
                                        Route::post('/destroy-all', 'destroyAll')->name('destroy-all');
                                        Route::post('/{id}', 'restore')->name('restore');
                                        Route::delete('/{id}', 'destroy')->name('destroy');
                                    });
                                });

                            Route::controller(AdminUserController::class)->group(function () {
                                Route::get('/', 'index')->name('index');
                                Route::post('/', 'store')->name('store');
                                Route::get('/{id}', 'edit')->name('edit');
                                Route::put('/{id}', 'update')->name('update');
                                Route::delete('/{id}', 'destroy')->name('destroy');
                            });

                            // Impersonation Routes
                            Route::prefix('impersonate')
                                ->name('impersonate.')
                                ->controller(ImpersonationController::class)
                                ->group(function () {
                                    Route::post('/stop', 'stop')->name('stop');
                                    Route::post('/{user}', 'start')
                                        ->name('start')
                                        ->middleware('permission:impersonate-users');
                                });
                        });

                    // Audit & History Routes
                    Route::get('audits', [AdminAuditController::class, 'index'])->name('audit.index');
                    Route::get('login-history', [AdminLoginHistoryController::class, 'index'])->name(
                        'login.history.index',
                    );
                    Route::post('login-history/bulk-destroy', [
                        AdminLoginHistoryController::class,
                        'bulkDestroy',
                    ])->name('login.history.bulk-destroy');

                    // Admin Notifications
                    if (config('guacpanel.notifications.enabled')) {
                        Route::prefix('notifications')
                            ->name('notifications.')
                            ->group(function () {
                                Route::get('/', [AdminAppNotificationsController::class, 'index'])->name('index');
                                Route::get('/create', [AdminAppNotificationsController::class, 'create'])->name(
                                    'create',
                                );
                                Route::post('/', [AdminAppNotificationsController::class, 'store'])->name('store');
                                Route::post('/bulk-destroy', [
                                    AdminAppNotificationsController::class,
                                    'bulkDestroy',
                                ])->name('bulk-destroy');
                                Route::get('/deleted', [AdminAppNotificationsController::class, 'deleted'])->name(
                                    'deleted.index',
                                );
                                Route::get('/{id}/edit', [AdminAppNotificationsController::class, 'edit'])->name(
                                    'edit',
                                );
                                Route::put('/{id}', [AdminAppNotificationsController::class, 'update'])->name('update');
                                Route::delete('/{id}', [AdminAppNotificationsController::class, 'destroy'])->name(
                                    'destroy',
                                );
                            });
                    }

                    // Permissions & Roles Routes
                    Route::get('permissions/roles', [AdminPermissionRoleController::class, 'index'])->name(
                        'permission.role.index',
                    );
                    Route::resource('roles', AdminRoleController::class)
                        ->only(['index', 'store', 'update', 'destroy'])
                        ->names('role');
                    Route::resource('permissions', AdminPermissionController::class)
                        ->only(['store', 'update', 'destroy'])
                        ->names('permission');

                    // Personalization Routes
                    Route::prefix('personalization')
                        ->name('personalization.')
                        ->group(function () {
                            Route::controller(AdminPersonalisationController::class)->group(function () {
                                Route::get('/', 'index')->name('index');
                                Route::post('/upload', 'upload')->name('upload');
                                Route::delete('/delete', 'delete')->name('delete.file');
                                Route::post('/update-info', 'updateInfo')->name('update.info');
                            });
                        });

                    // Backup Routes
                    Route::prefix('backup')
                        ->name('backup.')
                        ->group(function () {
                            Route::controller(AdminBackupController::class)->group(function () {
                                Route::get('/', 'index')->name('index');
                                Route::post('/', 'createBackup')->name('create');
                                Route::get('/download/{path}', 'download')->name('download');
                                Route::delete('/{path}', 'destroy')->name('destroy');
                            });
                        });

                    // Session Management Routes
                    Route::prefix('sessions')
                        ->name('sessions.')
                        ->group(function () {
                            Route::controller(AdminSessionController::class)->group(function () {
                                Route::get('/', 'index')->name('index');
                                Route::delete('/{sessionId}', 'destroy')->name('destroy');
                                Route::delete('/user/{userId}', 'destroyAllForUser')->name('destroy-all');
                            });
                        });

                    // Health Monitoring Routes
                    Route::controller(AdminHealthStatusController::class)
                        ->prefix('health')
                        ->name('health.')
                        ->group(function () {
                            Route::get('/', 'index')->name('index');
                            Route::post('refresh', 'runHealthChecks')->name('refresh');
                        });

                    // Master & Setup Routes (Wilayah, RTLH, Verifikasi)
                    Route::prefix('setup')
                        ->name('setup.')
                        ->middleware('permission:manage-setup')
                        ->group(function () {
                            Route::prefix('wilayah')
                                ->name('wilayah.')
                                ->controller(AdminSetupWilayahController::class)
                                ->group(function () {
                                    Route::get('/', 'index')->name('index');
                                    Route::post('/villages', 'storeVillage')->name('villages.store');
                                    Route::put('/villages/{village}', 'updateVillage')->name('villages.update');
                                    Route::delete('/villages/{village}', 'destroyVillage')->name('villages.destroy');
                                });

                            Route::prefix('rtlh')
                                ->name('rtlh.')
                                ->controller(AdminSetupRtlhController::class)
                                ->group(function () {
                                    Route::get('/', 'index')->name('index');
                                    Route::post('/', 'store')->name('store');
                                    Route::put('/{setupRtlh}', 'update')->name('update');
                                    Route::patch('/{setupRtlh}/toggle-status', 'toggleStatus')->name('toggle-status');
                                    Route::delete('/{setupRtlh}', 'destroy')->name('destroy');
                                });

                            Route::prefix('verif')
                                ->name('verif.')
                                ->controller(AdminSetupVerifController::class)
                                ->group(function () {
                                    Route::get('/', 'index')->name('index');
                                    Route::post('/fields', 'storeField')->name('fields.store');
                                    Route::put('/fields/{field}', 'updateField')->name('fields.update');
                                    Route::patch('/fields/{field}/toggle-status', 'toggleFieldStatus')->name(
                                        'fields.toggle-status',
                                    );
                                    Route::delete('/fields/{field}', 'destroyField')->name('fields.destroy');
                                });
                        });

                    // Admin Push Notification (FCM HTTP v1 Broadcast)
                    Route::prefix('fcm')
                        ->name('fcm.')
                        ->middleware('permission:manage-fcm')
                        ->controller(AdminFcmNotificationController::class)
                        ->group(function () {
                            Route::get('/', 'index')->name('index');
                            Route::post('/send', 'send')->name('send');
                        });

                    // Admin Pemukiman (Kawasan Kumuh & Bantaran Sungai)
                    Route::prefix('pemukiman')
                        ->name('pemukiman.')
                        ->middleware('permission:manage-pemukiman')
                        ->group(function () {
                            Route::prefix('kawasan-kumuh')
                                ->name('kawasan-kumuh.')
                                ->controller(AdminKawasanKumuhController::class)
                                ->group(function () {
                                    Route::get('/', 'index')->name('index');
                                    Route::post('/', 'store')->name('store');
                                    Route::put('/{kawasanKumuh}', 'update')->name('update');
                                    Route::delete('/{kawasanKumuh}', 'destroy')->name('destroy');
                                });

                            Route::prefix('bantaran-sungai')
                                ->name('bantaran-sungai.')
                                ->controller(AdminBantaranSungaiController::class)
                                ->group(function () {
                                    Route::get('/', 'index')->name('index');
                                    Route::post('/', 'store')->name('store');
                                    Route::put('/{bantaranSungai}', 'update')->name('update');
                                    Route::delete('/{bantaranSungai}', 'destroy')->name('destroy');
                                });
                        });

                    // Admin CMS (Berita, Syarat & Ketentuan, Galeri Foto, Galeri Video)
                    Route::prefix('cms')
                        ->name('cms.')
                        ->middleware('permission:manage-cms')
                        ->group(function () {
                            Route::prefix('posts')
                                ->name('posts.')
                                ->controller(AdminPostController::class)
                                ->group(function () {
                                    Route::get('/', 'index')->name('index');
                                    Route::post('/', 'store')->name('store');
                                    Route::put('/{post}', 'update')->name('update');
                                    Route::delete('/{post}', 'destroy')->name('destroy');
                                    Route::post('/upload-image', 'uploadImage')->name('upload-image');
                                });

                            Route::prefix('syarat-ketentuan')
                                ->name('syarat.')
                                ->controller(AdminSyaratController::class)
                                ->group(function () {
                                    Route::get('/', 'edit')->name('edit');
                                    Route::put('/', 'update')->name('update');
                                });

                            Route::prefix('gallery')
                                ->name('gallery.')
                                ->controller(AdminGalleryController::class)
                                ->group(function () {
                                    Route::get('/', 'index')->name('index');
                                    Route::post('/directories', 'storeDirectory')->name('directories.store');
                                    Route::delete('/directories/{directory}', 'destroyDirectory')->name(
                                        'directories.destroy',
                                    );
                                    Route::post('/directories/{directory}/files', 'uploadFile')->name('files.upload');
                                    Route::delete('/files/{file}', 'destroyFile')->name('files.destroy');
                                });

                            Route::prefix('videos')
                                ->name('videos.')
                                ->controller(AdminVideoController::class)
                                ->group(function () {
                                    Route::get('/', 'index')->name('index');
                                    Route::post('/', 'store')->name('store');
                                    Route::put('/{video}', 'update')->name('update');
                                    Route::delete('/{video}', 'destroy')->name('destroy');
                                });
                        });
                });
        });

        // Typesense routes
        Route::middleware(['throttle:60,1'])->group(function () {
            Route::get('/typesense/scoped-key', [TypesenseController::class, 'getScopedKey']);
            Route::post('/typesense/multi-search', [TypesenseController::class, 'multiSearch']);
        });
    });
});
