<?php

namespace App\Http\Controllers\gc;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Request;

class EmailSignatureController extends Controller
{
    public function edit()
    {
        $pageTitle = 'Company Settings';
        $description = 'Your company name (shown on AOPs and used as a fallback owner/GC label) and the signature block appended to outgoing emails.';

        $companyName = SiteSetting::get('company_name', 'General Contractor');
        $signature = SiteSetting::get('email_signature', "Jaswal Corp\nConstruction Management, Simplified");

        return view('gc.settings.email-signature', compact('pageTitle', 'description', 'companyName', 'signature'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'company_name' => 'nullable|string|max:255',
            'signature' => 'nullable|string|max:1000',
        ]);

        SiteSetting::set('company_name', $request->company_name);
        SiteSetting::set('email_signature', $request->signature);

        return redirect()->back()->with('success', 'Company settings updated.');
    }
}
