<?php

namespace App\Http\Controllers;

use App\Models\BankLetter;
use App\Models\User;
use App\Support\LetterMarks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;

class BankSignatureController extends Controller
{
    public function edit(Request $request)
    {
        $saved = [];
        foreach (['signature','stamp'] as $kind) {
            $saved[$kind] = is_file(LetterMarks::path($request->user(), $kind));
        }
        return response()->view('transfers.signature', compact('saved'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request)
    {
        $kind = $request->validate(['kind'=>'sometimes|in:signature,stamp'])['kind'] ?? 'signature';
        $path = LetterMarks::path($request->user(), $kind);
        $request->validate([
            $kind => 'required|file|max:2048|image|mimes:png,jpg,jpeg,webp|dimensions:max_width=3000,max_height=2000',
        ]);
        $file = $request->file($kind);
        $mime = $file->getMimeType();
        abort_unless(in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true), 422);
        File::ensureDirectoryExists(dirname($path), 0700);
        $image = 'data:'.$mime.';base64,'.base64_encode(File::get($file->getRealPath()));
        File::replace($path, Crypt::encryptString($image), 0600);

        return redirect()->route('letters.signature')->with('success', __('letters.'.$kind.'_saved'));
    }

    public function destroy(Request $request)
    {
        $kind = $request->validate(['kind'=>'sometimes|in:signature,stamp'])['kind'] ?? 'signature';
        $path = LetterMarks::path($request->user(), $kind);
        abort_if(is_file($path) && !File::delete($path), 500);
        return redirect()->route('letters.signature')->with('success', __('letters.'.$kind.'_removed'));
    }

    public function apply(Request $request, BankLetter $letter)
    {
        abort_unless($request->user()->canManageLetter($letter), 403);
        $input = $request->validate(['revision' => 'required|integer|min:1']);
        abort_unless((int) $input['revision'] === (int) $letter->revision, 409);
        $actor = $request->user();
        $image = LetterMarks::image($actor, 'signature');
        if (!$image && $actor->isStaff() && $actor->letter_granted_by) {
            // Never take the signing account from the browser.
            $admin = User::where('role', 'admin')->findOrFail($actor->letter_granted_by);
            $image = LetterMarks::image($admin, 'signature');
        }
        abort_unless($image, 404);
        return response()->json(['image' => $image])
            ->header('Cache-Control', 'private, no-store');
    }
}
