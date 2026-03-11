<?php

namespace App\Services;

use App\Models\ActivityLog;

class LoggerService
{
    public function log($action, $description = null, $userId = null)
    {
      ActivityLog::create([
          'user_id' => $userId ?? auth()->id(),
          'action' => $action,
          'description' => $description,
          'ip_address' => request()->ip(),
      ]);
    }
}
