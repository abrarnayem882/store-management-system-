<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Models\ActivityLog;
use App\Models\Setting;

final class SettingController extends Controller
{
    public function edit(): void
    {
        Auth::requireRole('admin');
        $this->view('settings.form', [
            'title' => 'Store Settings',
            'row'   => Setting::get(),
        ]);
    }

    public function update(): void
    {
        Auth::requireRole('admin');
        $this->requireCsrf();
        try {
            Setting::update([
                'store_name'      => trim((string)$this->input('store_name', 'My Store')),
                'currency'        => trim((string)$this->input('currency', 'USD')),
                'currency_symbol' => trim((string)$this->input('currency_symbol', '$')),
                'tax_percent'     => (float)$this->input('tax_percent', 0),
                'address'         => trim((string)$this->input('address', '')),
                'phone'           => trim((string)$this->input('phone', '')),
                'email'           => trim((string)$this->input('email', '')),
            ]);
            ActivityLog::log('update', 'setting', 1, 'Updated store settings.');
            Flash::success('Settings saved.');
        } catch (\Throwable $e) {
            Flash::error('Failed: ' . $e->getMessage());
        }
        $this->redirect(url('settings'));
    }
}
