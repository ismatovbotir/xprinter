<?php

namespace App\Models\Concerns;

use App\Support\Icons;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * A built-in icon and / or an own image, chosen by the admin.
 *
 * @property string|null $icon key of App\Support\Icons
 * @property string|null $image path on the public disk
 */
trait HasPicture
{
    protected static function bootHasPicture(): void
    {
        static::deleted(fn ($model) => $model->image && Storage::disk('public')->delete($model->image));
    }

    public function imageUrl(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }

    /** SVG is not accepted: files on the public disk open in the browser, and an SVG may carry scripts. */
    public static function pictureRules(): array
    {
        return [
            'icon' => ['nullable', 'string', Rule::in(array_keys(Icons::ALL))],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /** Forms without the picker (quick edit on the category page) leave the picture as it is. */
    public function savePicture(Request $request): void
    {
        if (! $request->has('icon')) {
            return;
        }

        $old = $this->image;
        $this->icon = $request->input('icon') ?: null;
        if ($request->hasFile('image')) {
            $this->image = $request->file('image')->store('icons', 'public');
        } elseif ($request->boolean('remove_image')) {
            $this->image = null;
        }
        $this->save();

        if ($old && $old !== $this->image) {
            Storage::disk('public')->delete($old);
        }
    }
}
