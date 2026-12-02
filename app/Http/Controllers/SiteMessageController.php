<?php

namespace App\Http\Controllers;

use App\Models\SiteMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SiteMessageController extends Controller
{
    private function audience(Request $request): string
    {
        $user = $request->user();
        abort_if($user?->tieneAlgunTipo(['administrador', 'moderador']), 403);
        return ! $user ? 'guests' : ($user->tieneTipo('vendedor') ? 'sellers' : 'buyers');
    }

    private function viewer(Request $request): string
    {
        return hash('sha256', $request->user() ? 'user:'.$request->user()->getKey() : 'guest:'.$request->session()->getId());
    }

    private function eligible(Request $request, SiteMessage $siteMessage, string $audience): bool
    {
        return $siteMessage->activeNow() && in_array($siteMessage->audience, ['all', $audience])
            && ($siteMessage->kind !== 'notice' || ($audience !== 'guests' && in_array($request->input('surface'), ['buyer-dashboard', 'seller-dashboard'])));
    }

    public function index(Request $request)
    {
        $audience = $this->audience($request);
        $views = DB::table('site_message_views')->where('viewer', $this->viewer($request))->get()->keyBy('site_message_id');
        $siteMessages = SiteMessage::orderBy('id')->get()->filter(fn ($m) => $this->eligible($request, $m, $audience))->map(function ($m) use ($views) {
            $view = $views->get($m->id);
            return [...$m->only(['id', 'kind', 'title', 'body', 'buttons', 'frequency', 'max_views', 'delay_seconds', 'interval_seconds']),
                'image' => $m->image ? Storage::disk('public')->url($m->image) : null,
                'views' => $view?->views ?? 0, 'last_seen_at' => $view?->last_seen_at,
                'visit' => $view?->visit];
        })->values();
        return response()->json(['messages' => $siteMessages])->header('Cache-Control', 'no-store, private');
    }

    public function seen(Request $request, SiteMessage $siteMessage)
    {
        $audience = $this->audience($request);
        $request->validate(['visit' => 'required|uuid']);
        abort_unless($siteMessage->kind === 'announcement' && $this->eligible($request, $siteMessage, $audience), 404);
        $viewer = $this->viewer($request);
        $allowed = DB::transaction(function () use ($siteMessage, $viewer, $request) {
            DB::table('site_message_views')->insertOrIgnore(['site_message_id' => $siteMessage->id, 'viewer' => $viewer, 'views' => 0]);
            $view = DB::table('site_message_views')->where('site_message_id', $siteMessage->id)->where('viewer', $viewer)->lockForUpdate()->first();
            if (($siteMessage->frequency === 'once' && $view->views >= 1)
                || ($siteMessage->frequency === 'limited' && $view->views >= $siteMessage->max_views)
                || (in_array($siteMessage->frequency, ['entry', 'session']) && $view->visit === $request->visit)
                || ($siteMessage->frequency === 'repeat' && $view->last_seen_at && now()->lt(\Illuminate\Support\Carbon::parse($view->last_seen_at)->addSeconds($siteMessage->interval_seconds)))) return false;
            DB::table('site_message_views')->where('id', $view->id)->update(['views' => $view->views + 1, 'last_seen_at' => now(), 'visit' => $request->visit]);
            return true;
        });
        return response()->json(['allowed' => $allowed]);
    }
}
