<?php

namespace App\Http\Controllers;

use App\Models\BankLetter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;

class BankSignatureController extends Controller
{
    private function path(Request $request): string
    {
        return storage_path('app/private/bank-signatures/'.(int) $request->user()->id.'.enc');
    }

    public function edit(Request $request)
    {
        return response()->view('transfers.signature', ['saved' => is_file($this->path($request))])
            ->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request)
    {
        $request->validate([
            'signature' => 'required|file|max:2048|image|mimes:png,jpg,jpeg,webp|dimensions:max_width=3000,max_height=2000',
        ]);
        $file = $request->file('signature');
        $mime = $file->getMimeType();
        abort_unless(in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true), 422);
        $path = $this->path($request);
        File::ensureDirectoryExists(dirname($path), 0700);
        $image = 'data:'.$mime.';base64,'.base64_encode(File::get($file->getRealPath()));
        File::replace($path, Crypt::encryptString($image), 0600);

        return redirect()->route('letters.signature')->with('success', __('letters.signature_saved'));
    }

    public function destroy(Request $request)
    {
        $path = $this->path($request);
        abort_if(is_file($path) && !File::delete($path), 500);
        return redirect()->route('letters.signature')->with('success', __('letters.signature_removed'));
    }

    public function apply(Request $request, BankLetter $letter)
    {
        $input = $request->validate(['revision' => 'required|integer|min:1']);
        abort_unless((int) $input['revision'] === (int) $letter->revision, 409);
        $path = $this->path($request);
        abort_unless(is_file($path), 404);
        return response()->json(['image' => Crypt::decryptString(File::get($path))])
            ->header('Cache-Control', 'private, no-store');
    }
}
