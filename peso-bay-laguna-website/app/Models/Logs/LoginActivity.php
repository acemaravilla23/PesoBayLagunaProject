<?php

namespace App\Models\Logs;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\User;

class LoginActivity extends Model
{
    use HasFactory;

    protected $table = 'login_activity_tbl';
    protected $primaryKey = 'login_id';

    const CREATED_AT = 'login_time';
    const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'login_status',
        'username_attempted',
        'failure_reason',
        'session_id',
        'ip_address',
        'user_agent',
        'device_type',
        'browser',
        'os_platform',
        'logout_time',
        'status',
    ];

    protected $casts = [
        'login_time' => 'datetime',
        'logout_time' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    /**
     * Check if IP address is rate limited (more than 5 failed attempts in 5 minutes)
     */
    public static function isRateLimited($ipAddress)
    {
        $failedAttempts = self::where('ip_address', $ipAddress)
            ->where('login_status', 'Failed')
            ->where('login_time', '>=', now()->subMinutes(5))
            ->count();

        return $failedAttempts >= 5;
    }

    /**
     * Log a login attempt
     */
    public static function logAttempt($email, $ipAddress, $status, $failureReason = null)
    {
        // Get user agent info
        $userAgent = request()->userAgent() ?? 'Unknown';
        $sessionId = session()->getId() ?? null;

        // Parse user agent for device/browser info
        $deviceType = self::getDeviceType($userAgent);
        $browser = self::getBrowser($userAgent);
        $os = self::getOS($userAgent);

        // Get user ID if login was successful
        $userId = null;
        if ($status === 'Success') {
            $user = \App\Models\User::where('email', $email)->first();
            $userId = $user ? $user->user_id : null;
        }

        return self::create([
            'user_id' => $userId,
            'login_status' => $status,
            'username_attempted' => $email,
            'failure_reason' => $failureReason,
            'session_id' => $sessionId,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'device_type' => $deviceType,
            'browser' => $browser,
            'os_platform' => $os,
        ]);
    }

    /**
     * Parse device type from user agent
     */
    private static function getDeviceType($userAgent)
    {
        if (preg_match('/(tablet|ipad|playbook)|(android(?!.*(mobi|opera mini)))/i', $userAgent)) {
            return 'Tablet';
        }
        if (preg_match('/(up.browser|up.link|mmp|symbian|smartphone|midp|wap|phone|android|iemobile)/i', $userAgent)) {
            return 'Mobile';
        }
        return 'Desktop';
    }

    /**
     * Parse browser from user agent
     */
    private static function getBrowser($userAgent)
    {
        $browsers = [
            'Edge' => 'Edg',
            'Chrome' => 'Chrome',
            'Firefox' => 'Firefox',
            'Safari' => 'Safari',
            'Opera' => 'OPR|Opera',
            'IE' => 'MSIE|Trident',
        ];

        foreach ($browsers as $name => $pattern) {
            if (preg_match("/$pattern/i", $userAgent)) {
                return $name;
            }
        }

        return 'Unknown';
    }

    /**
     * Parse OS from user agent
     */
    private static function getOS($userAgent)
    {
        $os_array = [
            'Windows 11' => 'Windows NT 10.0.*Build 22',
            'Windows 10' => 'Windows NT 10.0',
            'Windows 8.1' => 'Windows NT 6.3',
            'Windows 8' => 'Windows NT 6.2',
            'Windows 7' => 'Windows NT 6.1',
            'Mac OS X' => 'Mac OS X',
            'Android' => 'Android',
            'Linux' => 'Linux',
            'iOS' => 'iPhone|iPad|iPod',
        ];

        foreach ($os_array as $name => $pattern) {
            if (preg_match("/$pattern/i", $userAgent)) {
                return $name;
            }
        }

        return 'Unknown';
    }
}

