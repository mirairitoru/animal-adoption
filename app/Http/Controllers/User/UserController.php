<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateUserProfileRequest;
use App\Models\AdoptionMatch;
use App\Models\Favorite;
use App\Support\Base64Image;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    public function mypage()
    {
        $user = Auth::guard('web')->user();
        // withQueryString()：片方のページを送っても、もう片方のページ番号（URL の ?pending_page=2 など）を残す
        // fragment()：ページを送ったあと、画面をその一覧の位置（#index / #match）に合わせる
        $favorites = Favorite::with('animal')->where('user_id', $user->id)->where('status', 'pending')->latest()
            ->paginate(3, ['*'], 'pending_page')->withQueryString()->fragment('index');
        $matches = AdoptionMatch::where('user_id', $user->id)->with('animal')->latest()
            ->paginate(3, ['*'], 'matched_page')->withQueryString()->fragment('match');
        return view('user.mypage', compact(
            'user',
            'favorites',
            'matches',
        ));
    }

    public function edit()
    {
        $user = Auth::guard('web')->user();
        return view('user.edit', compact('user'));
    }

    public function update(UpdateUserProfileRequest $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::guard('web')->user();

        if(!$user) {
            return redirect()->route('home');
        }

        // 画像は、プロフィールを更新する「前」に中身とサイズを確認する
        $imageBinary = null;

        if($request->filled('cropped_image') && $request->deleteUserImage !== '1') {
            $imageBinary = Base64Image::decode($request->cropped_image);

            if($imageBinary === null) {
                return back()
                    ->withErrors(['cropped_image' => Base64Image::ERROR_MESSAGE])
                    ->withInput($request->except('cropped_image'));
            }
        }

        $user->update($request->safe()->except('cropped_image'));

        if($request->deleteUserImage === '1') {
            if($user->image) {
                Storage::disk('public')->delete($user->image->path);
                $user->image()->delete();
            }
        }

        if($imageBinary !== null) {
            if($user->image) {
                Storage::disk('public')->delete($user->image->path);
                $user->image()->delete();
            }

            $path = 'user/' .uniqid() .'.jpg';

            Storage::disk('public')->put($path, $imageBinary);
            $user->image()->create([
                'path' => $path
            ]);
        }
        // マイページに戻す
        return redirect()->route('user.mypage')->with('success', 'プロフィールを更新しました');
    }
}
