<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** سجل نشاط الإدارة: صاحب العيادة بس (middleware owner). */
class ActivityController extends Controller
{
    public function index(Request $request)
    {
        $query = DB::table('activity_logs')->orderByDesc('id');
        if (array_key_exists($action = (string) $request->query('action'), Audit::labels())) {
            $query->where('action', $action);
        }

        return view('admin.activity', [
            'logs' => $query->paginate(25)->withQueryString(),
            'labels' => Audit::labels(),
        ]);
    }
}
