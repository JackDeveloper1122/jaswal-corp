<?php

namespace App\Http\Controllers\Subcontractor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Project;
use App\Models\UserComplianceDocument;
use Illuminate\Support\Facades\Auth;

class ComplianceController extends Controller
{
    public function compliance()
    {
        $pageTitle = 'Compliance Certificate';
        $description = 'View and manage your compliance documents.';
        $complianceDocs = UserComplianceDocument::where('user_id', Auth::id())->get();

        return view('subcontractor.compliance.index', compact('pageTitle', 'description', 'complianceDocs'));
    }
}
