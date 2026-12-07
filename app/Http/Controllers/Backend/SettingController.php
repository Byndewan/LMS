<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SmtpSetting;
use App\Models\SiteSetting;
use Illuminate\Validation\Rule;
use App\Support\Uploads;
use App\Support\SiteMode;
use App\Models\Category;
use Intervention\Image\Laravel\Facades\Image;

class SettingController extends Controller
{
    public function SmtpSetting()
    {
        $smtp = SmtpSetting::find(1);
        return view('admin.backend.setting.smtp_update',compact('smtp'));
    } 

    public function SmtpUpdate(Request $request)
    {
        $request->validate([
            'mailer' => ['nullable', 'string', 'max:50'],
            'host' => ['nullable', 'string', 'max:255'],
            'port' => ['nullable', 'integer', 'between:1,65535'],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'encryption' => ['nullable', 'in:tls,ssl,starttls'],
            'from_address' => ['nullable', 'email', 'max:255'],
        ]);

        $smtp = SmtpSetting::findOrFail($request->id);

        $data = $request->only(['mailer', 'host', 'port', 'username', 'encryption', 'from_address']);
        // The password field is left empty in the form: only replace it when a new one is typed.
        if ($request->filled('password')) {
            $data['password'] = $request->password;
        }
        $smtp->update($data);

        // Queue workers keep the old mail config in memory: ask them to restart after the current job.
        \Illuminate\Support\Facades\Artisan::call('queue:restart');

        // AppServiceProvider caches these settings; drop the cache so the new values are used.
        \Illuminate\Support\Facades\Cache::forget(\App\Providers\AppServiceProvider::SMTP_CACHE_KEY);

        $notification = array(
            'message' => 'Smtp Setting Updated Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }

    public function SiteSetting()
    {
        $site = SiteSetting::findOrFail(1);
        $categories = Category::withCount('courses')->orderBy('category_name')->get();

        return view('admin.backend.site.site_update', compact('site', 'categories'));
    }

    public function UpdateSite(Request $request)
    {
        $data = $request->validate([
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            // Shown as a link: only http(s) URLs (or # for none), never javascript: and the like.
            'facebook' => ['nullable', 'max:255', 'regex:/^(#|https?:\/\/\S+)$/i'],
            // Shown as a link: only http(s) URLs (or # for none), never javascript: and the like.
            'twitter' => ['nullable', 'max:255', 'regex:/^(#|https?:\/\/\S+)$/i'],
            'copyright' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'course_mode' => ['required', Rule::in([SiteMode::MULTI, SiteMode::SINGLE])],
            'single_category_id' => ['nullable', 'required_if:course_mode,single', 'integer', 'exists:categories,id'],
            'brand_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ], [
            'single_category_id.required_if' => 'Pilih kategori untuk mode Single kategori.',
            'brand_color.regex' => 'Warna harus berformat hex, contoh #5B3FD9.',
            'facebook.regex' => 'Link Facebook harus diawali https://',
            'twitter.regex' => 'Link Twitter harus diawali https://',
        ]);

        $site = SiteSetting::findOrFail(1);

        unset($data['logo']);
        $data['brand_color'] = strtoupper($data['brand_color']);
        // The category is remembered only while it is used (multi mode ignores it).
        if ($data['course_mode'] === SiteMode::MULTI) {
            $data['single_category_id'] = null;
        }

        if ($request->file('logo')) {
            $image = $request->file('logo');
            $name_gen = hexdec(uniqid()).'.'.$image->extension();
            Image::read($image)->resize(140, 41)->save('upload/logo/'.$name_gen);
            Uploads::delete($site->logo);
            $data['logo'] = 'upload/logo/'.$name_gen;
        }

        $site->update($data);
        SiteMode::forget();

        $notification = array(
            'message' => 'Site Setting Updated Successfully!',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }
}
