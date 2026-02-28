<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProductService
{
    /**
     * 商品一覧を取得
     */
    public function getProducts($request): array
    {
        $query = DB::table('products as p')
            ->select([
                'p.id', 'p.name', 'p.price', 'p.description', 
                'p.image_path', 'p.created_at'
            ])
            ->where('p.is_deleted', false)
            ->where('p.is_selling', true);

        // 検索条件
        if ($request->has('search') && $request->search) {
            $searchTerm = $request->search;
            $query->where(function($q) use ($searchTerm) {
                $q->where('p.name', 'LIKE', "%{$searchTerm}%")
                ->orWhere('p.description', 'LIKE', "%{$searchTerm}%");
            });
        }

        // カテゴリフィルター
        if ($request->has('category') && $request->category) {
            $query->where('p.category', $request->category);
        }

        // 価格範囲フィルター
        if ($request->has('price_range')) {
            $priceRanges = explode(',', $request->price_range);
            $query->where(function($q) use ($priceRanges) {
                foreach ($priceRanges as $range) {
                    if ($range === '0-1000') {
                        $q->orWhereBetween('p.price', [0, 1000]);
                    } elseif ($range === '1000-5000') {
                        $q->orWhereBetween('p.price', [1000, 5000]);
                    } // 他の価格範囲も同様に...
                }
            });
        }

        // ソート
        switch ($request->get('sort', 'created_at')) {
            case 'price_asc':
                $query->orderBy('p.price', 'asc');
                break;
            case 'price_desc':
                $query->orderBy('p.price', 'desc');
                break;
            default:
                $query->orderBy('p.created_at', 'desc');
        }

        // ページネーション
        $perPage = 12;
        $page = $request->get('page', 1);
        $offset = ($page - 1) * $perPage;
        
        $products = $query->skip($offset)->take($perPage)->get();
        
        // 画像URLと価格の変換
        $products = $products->map(function ($product) {
            $product->image_path = $this->getImageUrl($product->image_path);
            $product->price = $this->formatPrice($product->price);
            return $product;
        });

        return [
            'products' => $products,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $query->count()
            ]
        ];
    }

    /**
     * 商品詳細を取得（新規追加）
     */
    public function getProductById($id): ?object
    {
        Log::info('ProductService::getProductById 開始: ID=' . $id);
        
        try {
            $product = DB::table('products as p')
                ->select([
                    'p.id',
                    'p.name',
                    'p.price',
                    'p.description',
                    'p.image_path',
                    'p.display_order',
                    'p.is_selling',
                    'p.created_at',
                    'p.updated_at'
                ])
                ->where('p.id', $id)
                ->where('p.is_deleted', false)
                ->where('p.is_selling', true)
                ->first();

            if (!$product) {
                Log::warning('商品が見つかりません: ID=' . $id);
                return null;
            }

            Log::info('商品詳細取得成功: ' . $product->name);

            // 画像URLと価格のフォーマット
            $product->image_path = $this->getImageUrl($product->image_path);
            $product->price = $this->formatPrice($product->price);

            return $product;

        } catch (\Exception $e) {
            Log::error('商品詳細取得エラー: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * 画像URLを取得
     */
    private function getImageUrl(?string $imagePath): ?string
    {
        if (!$imagePath) {
            Log::info('画像パスが空のためnullを返却');
            return null;
        }

        Log::info('画像URL生成開始: ' . $imagePath);

        // 既に完全なURLの場合はそのまま返す
        if (str_starts_with($imagePath, 'http')) {
            Log::info('既にHTTPURLなのでそのまま返却: ' . $imagePath);
            return $imagePath;
        }

        // 管理者側のAPIから画像を取得するURL生成
        $adminImageUrl = "http://localhost:8000/api/images/{$imagePath}";
        Log::info('管理者API画像URL生成: ' . $adminImageUrl);
        
        return $adminImageUrl;
    }

    /**
     * 価格をフォーマット
     */
    private function formatPrice($price): string
    {
        if (!$price) {
            return '価格未設定';
        }

        return number_format($price) . '円（＋税）';
    }
}