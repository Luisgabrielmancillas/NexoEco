<?php

namespace App\Http\Controllers;

use App\Models\SiteMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AdminSiteMessageController extends Controller
{
    public function index(string $kind)
    {
        return view('administrador.site-messages.index', ['kind' => $kind, 'messages' => SiteMessage::where('kind', $kind)->latest('id')->paginate(15)]);
    }

    public function create(string $kind)
    {
        return view('administrador.site-messages.form', ['kind' => $kind, 'message' => new SiteMessage(['kind' => $kind, 'enabled' => true, 'frequency' => 'session', 'audience' => 'all', 'delay_seconds' => 5, 'max_views' => 1, 'interval_seconds' => 60])]);
    }

    public function edit(string $kind, SiteMessage $siteMessage)
    {
        abort_unless($siteMessage->kind === $kind, 404);
        return view('administrador.site-messages.form', ['kind' => $kind, 'message' => $siteMessage]);
    }

    public function save(Request $request, string $kind, ?SiteMessage $siteMessage = null)
    {
        abort_if($siteMessage && $siteMessage->kind !== $kind, 404);
        $data = $request->validate([
            'title' => 'required|string|max:180', 'body' => 'required|string|max:5000',
            'enabled' => 'required|boolean', 'audience' => ['required', Rule::in($kind === 'notice' ? ['all', 'buyers', 'sellers'] : ['all', 'guests', 'buyers', 'sellers'])],
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120', 'remove_image' => 'nullable|boolean',
            'buttons' => 'nullable|array|max:3', 'buttons.*.label' => 'nullable|string|max:60',
            'buttons.*.url' => ['nullable', 'string', 'max:500', 'regex:~^(?:/(?!/)[^\\\\\s]*|\#[^\s]*)$~'],
            'starts_at' => 'nullable|date_format:Y-m-d\TH:i', 'ends_at' => 'nullable|date_format:Y-m-d\TH:i|after:starts_at',
            'weekdays' => 'nullable|array|max:7', 'weekdays.*' => 'integer|between:1,7',
            'daily_start' => 'nullable|date_format:H:i', 'daily_end' => 'nullable|date_format:H:i|after:daily_start',
            'frequency' => ['required', Rule::in(['entry', 'session', 'once', 'limited', 'repeat'])],
            'max_views' => 'required|integer|min:1|max:1000', 'delay_seconds' => 'required|integer|min:0|max:3600',
            'interval_seconds' => 'required|integer|min:10|max:604800',
        ]);
        $buttons = [];
        foreach ($data['buttons'] ?? [] as $i => $button) {
            if (empty($button['label']) && empty($button['url'])) continue;
            if (empty($button['label']) || empty($button['url'])) {
                throw \Illuminate\Validation\ValidationException::withMessages(["buttons.$i.label" => 'Cada botón necesita texto y destino.']);
            }
            $buttons[] = $button;
        }
        $data['buttons'] = $buttons;
        $data['weekdays'] = $data['weekdays'] ?? null;
        foreach (['starts_at', 'ends_at'] as $field) {
            $data[$field] = empty($data[$field]) ? null : Carbon::createFromFormat('Y-m-d\TH:i', $data[$field], 'America/Mexico_City')->utc();
        }
        $oldImage = $siteMessage?->image;
        $data['image'] = $request->hasFile('image') ? $request->file('image')->store('site-messages', 'public') : ($request->boolean('remove_image') ? null : $oldImage);
        unset($data['remove_image']);
        $siteMessage ??= new SiteMessage;
        $siteMessage->fill([...$data, 'kind' => $kind])->save();
        if ($oldImage && $oldImage !== $siteMessage->image) Storage::disk('public')->delete($oldImage);
        return redirect()->route('admin.site-messages.index', $kind)->with('success', 'Contenido guardado. Se actualizará automáticamente en las páginas abiertas.');
    }

    public function destroy(string $kind, SiteMessage $siteMessage)
    {
        abort_unless($siteMessage->kind === $kind, 404);
        $siteMessage->delete();
        if ($siteMessage->image) Storage::disk('public')->delete($siteMessage->image);
        return back()->with('success', 'Contenido eliminado.');
    }
}
