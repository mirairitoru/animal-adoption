<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAnimalRequest;
use App\Http\Requests\UpdateAnimalRequest;
use App\Models\Animal;
use App\Support\Base64Image;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AnimalController extends Controller
{

    public function index(Request $request)
    {
        $query = Animal::with([
            'organization',
            'images' => function($q) {
                $q->orderBy('sort_order');
            }
        ])->where('adoption_status', '募集中');

        // 名前検索
        if($request->filled('keyword')) {
            $query->where(
                'animal_name',
                'like',
                '%' . $request->input('keyword') . '%'
            );
        }

        // 種類
        // 画面のチェックボックスは複数選べるので配列で届く（1つでも配列にそろえる）
        if($request->filled('species')) {
            $query->whereIn(
                'species',
                (array) $request->species
            );
        }

        // 年齢
        // 画面のチェックボックスは複数選べるので配列で届く（1つでも配列にそろえる）
        if($request->filled('age')) {
            $query->whereIn(
                'age',
                (array) $request->age
            );
        }

        // 性別
        // 画面のチェックボックスは複数選べるので配列で届く（1つでも配列にそろえる）
        if($request->filled('sex')) {
            $query->whereIn(
                'sex',
                (array) $request->sex
            );
        }
        // 性格
        if($request->filled('personality')) {
            $query->where(function($q)
            use ($request) {
                foreach((array)$request->personality as $personality) {
                    $q->orWhereJsonContains(
                        'personality',
                        $personality
                    );
                }
            });
        }

        $animals = $query
            ->paginate(16)
            ->withQueryString();

        $favoriteIds = [];

        // お気に入り（ユーザー・「興味あり」とは別）
        $bookmarkIds = [];

        if(Auth::guard('web')->check()) {

            /** @var \App\Models\User $user */
            $user = Auth::guard('web')->user();

            $favoriteIds = $user->favorites()
                ->whereIn('status', ['pending', 'matched'])
                ->pluck('animal_id')
                ->toArray();

            $bookmarkIds = $user->bookmarks()
                ->pluck('animal_id')
                ->toArray();
        }

        foreach($animals as $animal) {
            $animal->isFavorited = in_array($animal->id, $favoriteIds);
            $animal->isBookmarked = in_array($animal->id, $bookmarkIds);
        }

        return view('index', compact('animals'));
    }

    // 動物登録画面
    public function create()
    {
        $animal = new Animal;
        return view('org.animals.create', compact('animal'));
    }

    public function edit(Animal $animal)
    {
        abort_unless($animal->organization_id === Auth::guard('org')->id(), 403);

        if($animal->matche()->where('status', '譲渡完了')->exists()) {
            return redirect()
                ->route('org.mypage')
                ->with('error', '譲渡完了のため編集できません');
        }

        if($animal->favorites()->where('status', 'matched')->exists()) {
            return redirect()
                ->route('org.mypage')
                ->with('error', 'マッチ中のため編集できません');
        }

        return view('org.animals.edit', compact('animal'));
    }

    // 動物登録保存処理
    public function store(StoreAnimalRequest $request)
    {
        // 画像のチェック（中身・サイズ・枚数）は、動物を保存する「前」に行う
        $images = $request->filled('animalImages')
            ? json_decode($request->animalImages, true)
            : [];

        $newImages = is_array($images) ? $this->decodeNewImages($images) : null;

        if($newImages === null) {
            return back()
                ->withErrors(['animalImages' => Base64Image::ERROR_MESSAGE])
                ->withInput($request->except('animalImages'));
        }

        if(count($images) > 5) {
            return back()->withErrors(['animalImages' => '画像は最大5枚までです'])->withInput();
        }

        $animal = Animal::create([
            'animal_name' => $request->animal_name,
            'species' => $request->species,
            'age' => $request->age,
            'sex' => $request->sex,
            'personality' => $request->personality,
            'health_status' => $request->health_status,
            'comment' => $request->comment,
            'adoption_status' => '募集中',

            'organization_id' => Auth::guard('org')->id(),
        ]);

        foreach ($newImages as $index => $binary) {
            $path = 'animals/' .uniqid() . '.jpg';

            Storage::disk('public')->put($path, $binary);

            $animal->images()->create([
                'path' => $path,
                'sort_order' => $index,
            ]);
        }

        return redirect()->route('org.mypage');
    }

    public function update(UpdateAnimalRequest $request, Animal $animal)
    {
        // 譲渡完了の動物は、直接リクエストされても更新させない
        if($animal->matche()->where('status', '譲渡完了')->exists()) {
            return redirect()
                ->route('org.mypage')
                ->with('error', '譲渡完了のため編集できません');
        }

        if($animal->favorites()->where('status', 'matched')->exists()) {
            return redirect()
                ->route('org.mypage')
                ->with('error', 'マッチ中のため編集できません');
        }

        // 画像のチェック（中身・サイズ・枚数）は、動物を更新する「前」に行う
        $images = $request->filled('animalImages')
            ? json_decode($request->animalImages, true)
            : [];

        $newImages = is_array($images) ? $this->decodeNewImages($images) : null;

        if($newImages === null) {
            return back()
                ->withErrors(['animalImages' => Base64Image::ERROR_MESSAGE])
                ->withInput($request->except('animalImages'));
        }

        if(count($images) > 5) {
            return back()->withErrors(['animalImages' => '画像は最大5枚までです'])->withInput();
        }

        $animal->update([
            'animal_name' => $request->animal_name,
            'species' => $request->species,
            'age' => $request->age,
            'sex' => $request->sex,
            'personality' => $request->personality,
            'health_status' => $request->health_status,
            'comment' => $request->comment,
        ]);

        if($images) {

            foreach ($images as $index => $imageData) {

                // URLなら並び順だけ更新
                if(str_starts_with($imageData, asset('storage'). '/',)) {

                    $path = str_replace(
                        asset('storage') . '/',
                        '',
                        $imageData
                    );

                    $animal->images()
                        ->where('path', $path)
                        ->update([
                            'sort_order' => $index
                        ]);

                    continue;
                }

                // 新規base64画像（確認済みの中身を保存する）
                $path = 'animals/' . uniqid() . '.jpg';

                Storage::disk('public')->put(
                    $path,
                    $newImages[$index]
                );

                $animal->images()->create([
                    'path' => $path,
                    'sort_order' => $index,
                ]);
            }
        }

        if($request->filled('deletedImages')) {
            $deletePaths = json_decode($request->deletedImages, true) ?? [];

            foreach($animal->images as $img) {
                if(in_array(asset('storage/' .$img->path), $deletePaths)) {
                    Storage::disk('public')->delete($img->path);
                    $img->delete();
                }
            }
        }

        return redirect()->route('org.mypage')->with('success', '動物プロフィールを更新しました');
    }

    public function destroy(Animal $animal)
    {

        if($animal->organization_id !== Auth::guard('org')->id()){
            abort(403);
        }

        if($animal->matche()->exists()) {
            return back()->with(
                'error',
                "{$animal->adoption_status}の動物は削除できません"
            );
        }

        foreach($animal->images as $img) {
            Storage::disk('public')->delete($img->path);
            $img->delete();
        }
        $animal->delete();

        return redirect()->route('org.mypage')->with('success', '削除しました');
    }

    // 新しく送られた base64 画像の中身とサイズを確認し、[並び順 => 画像の中身] を返す
    // 1枚でも画像として正しくなければ null を返す
    private function decodeNewImages(array $images): ?array
    {
        $decoded = [];

        foreach($images as $index => $imageData) {
            // 登録済みの画像（URL）は、並び順の更新だけなので確認しない
            if(is_string($imageData) && str_starts_with($imageData, asset('storage/'))) {
                continue;
            }

            $binary = Base64Image::decode($imageData);

            if($binary === null) {
                return null;
            }

            $decoded[$index] = $binary;
        }

        return $decoded;
    }
}
