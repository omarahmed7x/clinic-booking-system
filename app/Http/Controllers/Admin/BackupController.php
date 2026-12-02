<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\DatabaseBackup;
use App\Support\Prescriptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** نسخ احتياطي واستعادة لقاعدة البيانات — لصاحب العيادة بس (الروتات محمية بـ owner). */
class BackupController extends Controller
{
    public function index()
    {
        return view('admin.backups', ['backups' => DatabaseBackup::list()]);
    }

    public function store(Request $request)
    {
        $filename = DatabaseBackup::create($request->boolean('include_uploads'));
        Audit::log('backup.created', null, null, $filename);

        return back()->with('ok', 'اتعملت نسخة احتياطية: '.$filename);
    }

    public function download(string $filename)
    {
        abort_unless($filename === basename($filename), 404);
        $path = DatabaseBackup::path($filename);
        abort_unless(is_file($path), 404);
        Audit::log('backup.downloaded', null, null, $filename);

        return response()->download($path, $filename, ['Content-Type' => 'application/gzip']);
    }

    /** استعادة من ملف مرفوع. بياخد نسخة أمان من الوضع الحالي قبل الاستبدال. */
    public function restore(Request $request)
    {
        $data = $request->validate([
            'backup' => ['required', 'file', 'max:51200'],
            'confirm' => ['accepted'],
        ], [
            'confirm.accepted' => 'لازم تأكد إنك فاهم إن البيانات الحالية هتتبدل ببيانات النسخة.',
        ]);

        $tmp = $data['backup']->storeAs('backups', 'restore-upload-'.now()->format('YmdHis').'.tmp', 'local');
        $fullPath = Storage::disk('local')->path($tmp);
        try {
            $safety = DatabaseBackup::restore($fullPath);
        } catch (\Throwable $e) {
            return back()->withErrors(['backup' => 'الاستعادة فشلت: '.$e->getMessage().' — البيانات الحالية زي ما هي.']);
        } finally {
            @unlink($fullPath);
        }
        Audit::log('backup.restored', null, null, $data['backup']->getClientOriginalName());

        return back()->with('ok', 'تمت الاستعادة بنجاح. واتخزنت نسخة أمان من الوضع اللي كان قبلها: '.$safety.'. تنبيه: وضع وحدة الروشتات فضل زي ما هو ('.Prescriptions::label(Prescriptions::mode()).') ومارجعش من النسخة.');
    }

    public function destroy(string $filename)
    {
        abort_unless(DatabaseBackup::delete($filename), 404);
        Audit::log('backup.deleted', null, null, $filename);

        return back()->with('ok', 'اتمسحت النسخة.');
    }
}
