<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SadayaController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\DepositController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\WasteAiController;
Route::middleware(\App\Http\Middleware\SadayaPasswordGate::class)->group(function(){
Route::get('/', [SadayaController::class,'home'])->name('home');
Route::get('/login', [SadayaController::class,'loginForm'])->name('login');
Route::post('/login', [SadayaController::class,'login'])->middleware('throttle:5,1')->name('login.submit');
Route::get('/register', [SadayaController::class,'registerForm'])->name('register');
Route::post('/register', [SadayaController::class,'register'])->middleware('throttle:5,1')->name('register.submit');
Route::post('/logout', [SadayaController::class,'logout'])->name('logout');
Route::get('/dashboard', [SadayaController::class,'dashboard'])->name('dashboard');
Route::get('/riwayat', [SadayaController::class,'history'])->name('history');

Route::get('/jadwal', [SadayaController::class,'schedule'])->name('schedule');

Route::get('/profil', [SadayaController::class,'profile'])->name('profile');
Route::post('/profil/password', [SadayaController::class,'password'])->middleware('throttle:5,1')->name('profile.password');
Route::get('/analitik', [SadayaController::class,'analytics'])->name('analytics');
Route::get('/insight', [SadayaController::class,'insight'])->name('insight');
Route::get('/notifikasi', [SadayaController::class,'notifications'])->name('notifications');

Route::get('/warga', [MemberController::class,'index'])->name('members');
Route::get('/warga/tambah', [MemberController::class,'form'])->name('members.create');
Route::post('/warga', [MemberController::class,'save'])->name('members.store');
Route::get('/warga/{id}/edit', [MemberController::class,'form'])->whereNumber('id')->name('members.edit');
Route::post('/warga/{id}/edit', [MemberController::class,'save'])->whereNumber('id')->name('members.update');
Route::post('/warga/{id}/status', [MemberController::class,'status'])->whereNumber('id')->name('members.status');
Route::post('/warga/{id}/password', [MemberController::class,'reset'])->whereNumber('id')->middleware('throttle:10,1')->name('members.reset');
Route::get('/jadwal/tambah',[OperationsController::class,'scheduleForm'])->name('schedule.create');
Route::post('/jadwal/tambah',[OperationsController::class,'scheduleSave'])->name('schedule.store');
Route::get('/jadwal/{id}/edit',[OperationsController::class,'scheduleForm'])->whereNumber('id')->name('schedule.edit');
Route::post('/jadwal/{id}/edit',[OperationsController::class,'scheduleSave'])->whereNumber('id')->name('schedule.update');
Route::post('/jadwal/{id}/status',[OperationsController::class,'transition'])->whereNumber('id')->name('schedule.status');
Route::post('/jadwal/{id}/lengkap',[OperationsController::class,'complete'])->whereNumber('id')->name('schedule.complete');
Route::get('/harga',[OperationsController::class,'prices'])->name('prices');
Route::post('/harga/jenis',[OperationsController::class,'kind'])->name('prices.kind');
Route::post('/harga/jenis/{id}',[OperationsController::class,'toggle'])->whereNumber('id')->name('prices.toggle');
Route::post('/harga/tarif',[OperationsController::class,'price'])->name('prices.store');
Route::get('/setoran',[DepositController::class,'index'])->name('deposits');
Route::get('/setoran/tambah',[DepositController::class,'form'])->name('deposits.create');
Route::post('/setoran',[DepositController::class,'store'])->middleware('throttle:10,1')->name('deposits.store');
Route::get('/setoran/{id}',[DepositController::class,'show'])->whereNumber('id')->name('deposits.show');
Route::post('/setoran/{id}/verifikasi',[DepositController::class,'verify'])->whereNumber('id')->name('deposits.verify');
Route::get('/foto-setoran/{id}',[DepositController::class,'photo'])->whereNumber('id')->name('deposits.photo');
Route::get('/tabungan',[WalletController::class,'index'])->name('wallet');
Route::post('/tabungan',[WalletController::class,'store'])->name('wallet.store');
Route::post('/tabungan/{id}/proses',[WalletController::class,'process'])->whereNumber('id')->name('wallet.process');
Route::post('/ai/predict',[WasteAiController::class, 'predict'])->middleware('throttle:10,1')->name('sadaya.ai.predict');
});
