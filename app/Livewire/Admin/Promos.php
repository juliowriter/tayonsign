<?php

namespace App\Livewire\Admin;

use App\Models\AdminAction;
use App\Models\PromoSlot;
use App\Support\Promo;
use Illuminate\Support\Facades\File;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Promos extends Component
{
    use WithFileUploads;

    /** key => [mode, html[locale], link_url, alt[locale]] */
    public array $form = [];

    /** key => [breakpoint => TemporaryUploadedFile] */
    public array $uploads = [];

    /** key => locale of the open HTML/alt tab */
    public array $tab = [];

    public function mount(): void
    {
        foreach (array_keys(Promo::SLOTS) as $key) {
            $this->load($key);
            $this->tab[$key] = 'en';
        }
    }

    protected function slot(string $key): PromoSlot
    {
        abort_unless(isset(Promo::SLOTS[$key]), 404);

        return PromoSlot::firstOrCreate(['key' => $key], ['mode' => 'off', 'html' => [], 'images' => [], 'alt' => []]);
    }

    protected function load(string $key): void
    {
        $s = $this->slot($key);
        $this->form[$key] = [
            'mode' => $s->mode,
            'html' => array_merge(array_fill_keys(Promo::LOCALES, ''), $s->html ?? []),
            'link_url' => (string) $s->link_url,
            'alt' => array_merge(array_fill_keys(Promo::LOCALES, ''), $s->alt ?? []),
        ];
    }

    public function restoreDefault(string $key): void
    {
        abort_unless(isset(Promo::SLOTS[$key]), 404);
        $this->form[$key]['html'] = Promo::defaultHtml($key);
        $this->form[$key]['mode'] = 'html';
    }

    public function save(string $key): void
    {
        $s = $this->slot($key);
        $bps = array_keys(Promo::SLOTS[$key]['breakpoints']);
        $this->validate([
            "form.$key.mode" => 'required|in:off,html,image',
            "form.$key.html.*" => 'nullable|string|max:20000',
            "form.$key.link_url" => 'nullable|url:https,http|max:500',
            "form.$key.alt.*" => 'nullable|string|max:200',
            "uploads.$key.*" => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:1024',
        ], [], ["uploads.$key.*" => __('image'), "form.$key.link_url" => __('link')]);

        $images = $s->images ?? [];
        foreach ($this->uploads[$key] ?? [] as $bp => $file) {
            if (! $file || ! in_array($bp, $bps, true)) {
                continue;
            }
            $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$file->getMimeType()] ?? null;
            if (! $ext) {
                continue;
            }
            [$w, $h] = getimagesize($file->getRealPath()) ?: [0, 0];
            $name = sha1_file($file->getRealPath()).'.'.$ext;
            File::ensureDirectoryExists(storage_path('app/private/promos'));
            File::copy($file->getRealPath(), storage_path('app/private/promos/'.$name));
            $this->deleteUnused($images[$bp]['file'] ?? null, $name);
            $images[$bp] = ['file' => $name, 'w' => $w, 'h' => $h];
        }

        $f = $this->form[$key];
        if ($f['mode'] === 'image' && ! array_filter($images, fn ($i) => ! empty($i['file']))) {
            $this->addError("uploads.$key", __('Upload at least one image, or pick another mode.'));

            return;
        }

        $s->update([
            'mode' => $f['mode'],
            'html' => array_map(fn ($v) => trim((string) $v), $f['html']),
            'link_url' => trim($f['link_url']) ?: null,
            'alt' => array_map(fn ($v) => trim((string) $v), $f['alt']),
            'images' => $images,
            'updated_by' => auth()->id(),
        ]);
        AdminAction::log('promo.update', 'promo_slot', $s->id, ['key' => $key, 'mode' => $f['mode']]);
        $this->uploads[$key] = [];
        session()->flash("saved.$key", true);
    }

    public function removeImage(string $key, string $bp): void
    {
        $s = $this->slot($key);
        $images = $s->images ?? [];
        $old = $images[$bp]['file'] ?? null;
        unset($images[$bp]);
        if ($s->mode === 'image' && ! $images) {
            $s->mode = 'off';
            $this->form[$key]['mode'] = 'off';
        }
        $s->images = $images;
        $s->save();
        $this->deleteUnused($old);
        AdminAction::log('promo.remove_image', 'promo_slot', $s->id, ['key' => $key, 'breakpoint' => $bp]);
    }

    /** Delete an image file unless another slot/breakpoint still uses it. */
    protected function deleteUnused(?string $file, ?string $keep = null): void
    {
        if (! $file || $file === $keep) {
            return;
        }
        foreach (PromoSlot::all() as $slot) {
            foreach ($slot->images ?? [] as $img) {
                if (($img['file'] ?? null) === $file) {
                    return;
                }
            }
        }
        File::delete(storage_path('app/private/promos/'.$file));
    }

    /** Unsaved slot built from the form, for the live preview. */
    public function preview(string $key): PromoSlot
    {
        $f = $this->form[$key];
        $t = $this->tab[$key] ?? 'en';

        return new PromoSlot([
            'key' => $key,
            'mode' => $f['mode'],
            'html' => ['en' => trim($f['html'][$t] ?? '') ?: trim($f['html']['en'] ?? '')],
            'alt' => ['en' => trim($f['alt'][$t] ?? '') ?: trim($f['alt']['en'] ?? '')],
            'link_url' => $f['link_url'],
            'images' => $this->slot($key)->images ?? [],
        ]);
    }

    public function render()
    {
        $slots = PromoSlot::whereIn('key', array_keys(Promo::SLOTS))->get()->keyBy('key');

        return view('livewire.admin.promos', ['slots' => $slots])->title(__('Promo boxes'));
    }
}
