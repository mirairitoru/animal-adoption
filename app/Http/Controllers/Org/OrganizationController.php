<?php

namespace App\Http\Controllers\Org;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateOrganizationProfileRequest;
use App\Models\Animal;
use App\Models\Favorite;
use App\Support\Base64Image;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class OrganizationController extends Controller
{

    public function requests()
    {
        $org = Auth::guard('org')->user();

        $favorites = Favorite::whereHas('animal', function ($query) use($org){
            $query->where('organization_id', $org->id);
        })
        ->with(['user', 'animal'])
        ->latest()
        ->get();

        return view('org.requests', compact('favorites'));
    }
    
    public function mypage()
    {
        $org = Auth::guard('org')->user();
        $query = Animal::where('organization_id', $org->id);

        $animals = (clone $query)->paginate(6);

        $total = (clone $query)->count();

        $available = (clone $query)->where(
            'adoption_status',
            '募集中',
        )->count();

        $matching = (clone $query)->where(
            'adoption_status',
            'マッチ中',
        )->count();

        $adopted = (clone $query)->where(
            'adoption_status',
            '譲渡完了',
        )->count();
        
        $recentNotifications = $org->notifications()->latest()->take(4)->get();
        $allNotifications = $org->notifications()->latest()->get();
        $unreadCount = $org->unreadNotifications()->count();

        return view('org.mypage', compact('org', 'animals', 'total', 'available', 'matching', 'adopted' ,
            'recentNotifications', 'allNotifications', 'unreadCount'));
    }

    public function edit()
    {
        $org = Auth::guard('org')->user();
        return view('org.edit', compact('org'));
    }

    public function update(UpdateOrganizationProfileRequest $request)
    {
        /** @var \App\Models\Organization $org */
        $org = Auth::guard('org')->user();

        if(!$org) {
            return redirect()->route('home');
        }

        // トリミング画像は、プロフィールを更新する「前」に中身とサイズを確認する
        $imageBinary = null;

        if($request->cropped_image) {
            $imageBinary = Base64Image::decode($request->cropped_image);

            if($imageBinary === null) {
                return back()
                    ->withErrors(['cropped_image' => Base64Image::ERROR_MESSAGE])
                    ->withInput($request->except('cropped_image'));
            }
        }

        // 更新
        $org->update($request->safe()->except('cropped_image'));

        if($imageBinary !== null) {

            $oldImage = $org->image;

            $path = 'organization/' . uniqid() . '.jpg';

            Storage::disk('public')->put($path, $imageBinary);

            // imagesテーブル登録
            $org->image()->create([
                'path' => $path,
            ]);

            // 古い画像削除
            if($oldImage) {
                Storage::disk('public')->delete($oldImage->path);
                $oldImage->delete();
            }
        }

        // マイページに戻る
        return redirect()->route('org.mypage')->with('success', 'プロフィール更新しました');
    }
}
