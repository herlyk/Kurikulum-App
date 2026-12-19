<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{AdminController, AgendaController, AuthController, ExamRecordController, MenuController, MenuDocumentController, ProfileController, StudentController};

Route::get('/', [AgendaController::class,'home'])->name('home');
Route::get('/agenda/{agenda}', [AgendaController::class,'show'])->whereNumber('agenda')->name('agenda.show');
Route::get('/agenda/{agenda}/attachment', [AgendaController::class,'attachment'])->name('agenda.attachment');
Route::middleware('guest')->group(function () { Route::get('/login',[AuthController::class,'showLogin'])->name('login'); Route::post('/login',[AuthController::class,'login'])->name('login.attempt'); });
Route::post('/logout',[AuthController::class,'logout'])->middleware('auth')->name('logout');
Route::middleware(['auth','timeout'])->group(function () {
    Route::get('/dashboard',[AgendaController::class,'dashboard'])->name('dashboard');
    Route::get('/profil',[ProfileController::class,'edit'])->name('profile.edit');
    Route::put('/profil',[ProfileController::class,'update'])->name('profile.update');
    Route::get('/menu/{menu}/open',[MenuController::class,'open'])->name('menu.open');
    Route::resource('agenda',AgendaController::class)->except(['index','show']);
    Route::middleware('role:guru')->prefix('guru')->name('guru.')->group(function () {
        Route::get('/siswa',[StudentController::class,'teacherIndex'])->name('students.index');
        Route::get('/siswa/download',[StudentController::class,'downloadClass'])->name('students.download');
    });
    Route::post('/menus/{menu}/documents',[MenuDocumentController::class,'store'])->name('menu-documents.store');
    Route::post('/menus/{menu}/exam-records',[ExamRecordController::class,'store'])->name('exam-records.store');
    Route::post('/exam-records/{examRecord}/sign',[ExamRecordController::class,'sign'])->name('exam-records.sign');
    Route::get('/exam-records/{examRecord}/signature/{slot}',[ExamRecordController::class,'signature'])->where('slot','[12]')->name('exam-records.signature');
    Route::put('/admin/menus/{menu}/documents/{document}',[MenuDocumentController::class,'update'])->name('admin.menu-documents.update');
    Route::delete('/admin/menus/{menu}/documents/{document}',[MenuDocumentController::class,'destroy'])->name('admin.menu-documents.destroy');
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('/menus',MenuController::class)->only(['index','store','update','destroy']);
        Route::get('/students',[StudentController::class,'index'])->name('students.index');
        Route::get('/students/template',[StudentController::class,'downloadTemplate'])->name('students.template');
        Route::get('/students/create',[StudentController::class,'create'])->name('students.create');
        Route::post('/students',[StudentController::class,'store'])->name('students.store');
        Route::post('/students/sync',[StudentController::class,'sync'])->name('students.sync');
        Route::get('/students/{student}/edit',[StudentController::class,'edit'])->name('students.edit');
        Route::put('/students/{student}',[StudentController::class,'update'])->name('students.update');
        Route::delete('/students/{student}',[StudentController::class,'destroy'])->name('students.destroy');
        Route::get('/exam-records/download-all/{menu}',[ExamRecordController::class,'downloadAll'])->name('exam-records.download-all');
        Route::put('/exam-records/{examRecord}',[ExamRecordController::class,'update'])->name('exam-records.update');
        Route::delete('/exam-records/{examRecord}',[ExamRecordController::class,'destroy'])->name('exam-records.destroy');
        Route::get('/exam-records/{examRecord}/print',[ExamRecordController::class,'print'])->name('exam-records.print');
        Route::get('/teachers',[AdminController::class,'teachers'])->name('teachers'); Route::post('/teachers',[AdminController::class,'storeTeacher'])->name('teachers.store'); Route::post('/teachers/import',[AdminController::class,'importTeachers'])->name('teachers.import'); Route::put('/teachers/{teacher}',[AdminController::class,'updateTeacher'])->name('teachers.update'); Route::delete('/teachers/{teacher}',[AdminController::class,'destroyTeacher'])->name('teachers.destroy'); Route::put('/teachers/{teacher}/password',[AdminController::class,'resetPassword'])->name('teachers.password');
        Route::get('/reports',[AdminController::class,'reports'])->name('reports'); Route::get('/logs',[AdminController::class,'logs'])->name('logs'); Route::get('/export/{type}',[AdminController::class,'export'])->name('export');
    });
    Route::get('/menus/{menu}/documents/{document}/download',[MenuDocumentController::class,'download'])->name('menu-documents.download');
    Route::get('/{path}',[MenuController::class,'page'])->where('path','.+');
});
