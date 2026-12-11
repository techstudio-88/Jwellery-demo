<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\AuditService;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index()
    {
        $settings = Setting::getMany([
            'business_name' => 'JewelERP Showroom',
            'tagline' => 'Fine Jewellery & Bullion Suite',
            'phone' => '+91 22 2345 6789',
            'email' => 'contact@jewelerp.in',
            'address' => '142 Sheikh Memon Street, Zaveri Bazaar, Mumbai',
            'gstin' => '27AABCS1429B1Z5',
            'pan_number' => 'ABCPS1234D',
            'hallmark_center' => 'BIS Mumbai Assaying & Hallmarking Center',
            'default_rate_city' => 'guwahati',
            'default_making_type' => 'per_gram',
            'default_making_rate' => '650',
            'default_wastage_pct' => '2.0',
            'default_gst_rate' => '3.0',
            'currency_symbol' => '₹',
        ]);

        return view('settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'business_name' => 'required|string|max:120',
            'tagline' => 'nullable|string|max:200',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:100',
            'address' => 'nullable|string',
            'gstin' => 'nullable|string|max:30',
            'pan_number' => 'nullable|string|max:30',
            'hallmark_center' => 'nullable|string|max:120',
            'default_rate_city' => 'nullable|string|max:50',
            'default_making_type' => 'nullable|string',
            'default_making_rate' => 'nullable|numeric|min:0',
            'default_wastage_pct' => 'nullable|numeric|min:0',
            'default_gst_rate' => 'nullable|numeric|min:0',
            'currency_symbol' => 'nullable|string|max:10',
        ]);

        $timestamp = now();
        $rows = [];
        foreach ($data as $key => $value) {
            $rows[] = [
                'key' => $key,
                'value' => (string) ($value ?? ''),
                'group' => 'general',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];
        }
        Setting::upsert($rows, ['key'], ['value', 'group', 'updated_at']);

        AuditService::log('Settings', 'update', "Updated showroom settings, Business Name: {$data['business_name']}");

        return back()->with('success', 'Showroom settings & business profile updated successfully!');
    }
}

