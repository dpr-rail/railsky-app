<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PhotoCropController extends Controller
{
    public function uploadCroppedPhoto(Request $request)
    {
        $request->validate([
            'photo' => 'required|image|max:5120',
            'directory' => ['required', 'string', 'in:passport-photos,signatures,driving-licenses,additional-certificates,employee-documents'],
        ]);

        try {
            $photo = $request->file('photo');
            $directory = $request->input('directory');

            // Generate unique filename
            $filename = Str::ulid().'.jpg';
            $path = $directory.'/'.$filename;

            // Store the cropped photo
            Storage::disk('public')->put($path, $photo->getContent());

            return response()->json([
                'success' => true,
                'filename' => $path,
                'message' => 'Foto erfolgreich gespeichert',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Fehler beim Speichern des Fotos: '.$e->getMessage(),
            ], 500);
        }
    }

    public function removePassportPhoto(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|integer',
        ]);

        try {
            $employeeId = $request->input('employee_id');

            // Find employee
            $employee = \App\Models\Employee::find($employeeId);

            if (! $employee) {
                return response()->json([
                    'success' => false,
                    'message' => 'Mitarbeiter nicht gefunden',
                ], 404);
            }

            // Check tenant access
            if ($employee->tenant_id !== auth()->user()->tenant_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Zugriff verweigert',
                ], 403);
            }

            // Delete old photo file if exists
            if ($employee->passport_photo) {
                $oldPhotoPath = 'public/'.$employee->passport_photo;
                if (Storage::exists($oldPhotoPath)) {
                    Storage::delete($oldPhotoPath);
                }
            }

            // Remove photo reference from database
            $employee->passport_photo = null;
            $employee->save();

            return response()->json([
                'success' => true,
                'message' => 'Passfoto erfolgreich entfernt',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Fehler beim Entfernen des Fotos: '.$e->getMessage(),
            ], 500);
        }
    }
}
