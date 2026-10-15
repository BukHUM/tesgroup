<?php

namespace App\Http\Controllers\Concerns;

use App\Support\EquipmentFormRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

trait HandlesEquipmentPhoto
{
    /**
     * @return array<string, string>
     */
    protected function equipmentPhotoValidationRules(): array
    {
        return EquipmentFormRules::photo();
    }

    protected function storeNewEquipmentPhoto(Request $request, string $storageFolder): ?string
    {
        if (! $request->hasFile('photo')) {
            return null;
        }

        return $request->file('photo')->store($storageFolder, 'public');
    }

    protected function resolveEquipmentPhotoPath(Request $request, ?string $currentPath, string $storageFolder): ?string
    {
        $photoPath = $currentPath;

        if ($request->boolean('remove_equipment_photo')) {
            $this->deleteEquipmentPhotoFile($photoPath);
            $photoPath = null;
        }

        if ($request->hasFile('photo')) {
            $this->deleteEquipmentPhotoFile($photoPath);
            $photoPath = $request->file('photo')->store($storageFolder, 'public');
        }

        return $photoPath;
    }

    protected function deleteEquipmentPhotoFile(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
