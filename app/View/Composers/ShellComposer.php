<?php

namespace App\View\Composers;

use App\Support\SidebarState;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Illuminate\View\View;

/**
 * Provides authenticated shell metadata, sidebar navigation items, and audio playlist to layout partials.
 */
class ShellComposer
{
    public function compose(View $view): void
    {
        $user = Auth::user();
        $photoUrl = $user
            ? $user->photoUrl()
            : asset('media/avatars/blank.png');
        $photoStyle = $user ? $user->photoStyle() : '';

        $audioPlaylist = [];
        if ($user) {
            $tracks = $user->audioTracks()->orderBy('sort_order')->get(['filename']);
            foreach ($tracks as $track) {
                $audioPlaylist[] = url('/audio/' . basename($track->filename));
            }
        }

        $activeUrl = SidebarState::activeUrl();
        $currentPath = '/' . trim(Request::path(), '/');
        $chatbotUrl = route('chatbot.index');
        if (!SidebarState::is($chatbotUrl, 'chatbot.index') && $currentPath !== '/support/chatbot') {
            // Carry the source page so the chatbot can answer with page-aware context.
            $chatbotUrl .= '?from=' . rawurlencode($currentPath);
        }
        $navItems = [
            'dashboard' => ['url' => route('dashboard'), 'active' => SidebarState::is(route('dashboard'))],
            'client' => ['url' => route('client'), 'active' => SidebarState::is(route('client'))],
            'project' => ['url' => route('project.index'), 'active' => SidebarState::is(route('project.index'))],
            'mom' => ['url' => route('minutes-of-meeting.index'), 'active' => SidebarState::is(route('minutes-of-meeting.index'))],
            'mom_leave' => ['url' => route('mom-leave.index'), 'active' => SidebarState::is(route('mom-leave.index'))],
            'ticket' => ['url' => route('ticket.index'), 'active' => SidebarState::is(route('ticket.index'))],
            'manager_report' => ['url' => route('manager-report'), 'active' => SidebarState::is(route('manager-report'))],
            'user_management' => ['url' => route('user-management'), 'active' => SidebarState::is(route('user-management'))],
            'access_control' => ['url' => route('access-control.index'), 'active' => SidebarState::is(route('access-control.index'))],
            'chatbot' => ['url' => $chatbotUrl, 'active' => SidebarState::is(route('chatbot.index'))],
            'activity_log' => ['url' => route('activity-logs.index'), 'active' => SidebarState::is(route('activity-logs.index'))],
            'profile' => ['url' => route('profile.index'), 'active' => SidebarState::is(route('profile.index'))],
        ];

        $view->with([
            'shellUser' => $user,
            'shellUserPhoto' => $photoUrl,
            'shellUserPhotoStyle' => $photoStyle,
            'headerPhoto' => $photoUrl,
            'isDashboard' => Request::routeIs('dashboard', 'dashboard.*'),
            'audioPlaylist' => $audioPlaylist,
            'sidebarActiveUrl' => $activeUrl,
            'sidebarNav' => $navItems,
            'splashUserName' => $user?->name ?? 'User',
            'authUserId' => $user?->id,
        ]);
    }
}
