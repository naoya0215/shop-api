<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class ProductController extends Controller
{
    private ProductService $productService;

    public function __construct(ProductService $productService)
    {
        $this->productService = $productService;
    }

    /**
     *  新着商品
     */
    public function newarrivals(Request $request): JsonResponse
    {
        try {
            $result = $this->productService->getProducts($request);
            
            return response()->json([
                'success' => true,
                ...$result
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => '商品データの取得に失敗しました',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     *  商品一覧
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $productService = new ProductService();
            $result = $productService->getProducts($request);
            
            return response()->json([
                'success' => true,
                ...$result
            ])->header('Access-Control-Allow-Origin', '*');
            
        } catch (\Exception $e) {
            Log::error('商品一覧取得エラー: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => '商品データの取得に失敗しました',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500)->header('Access-Control-Allow-Origin', '*');
        }
    }

    /**
     * 商品詳細取得
     */
    public function show($id): JsonResponse
    {
        try {
            Log::info('商品詳細取得開始: ID=' . $id);
            
            $productService = new ProductService();
            $result = $productService->getProductById($id);
            
            if (!$result) {
                return response()->json([
                    'success' => false,
                    'message' => '商品が見つかりません'
                ], 404)->header('Access-Control-Allow-Origin', '*');
            }
            
            return response()->json([
                'success' => true,
                'product' => $result
            ])->header('Access-Control-Allow-Origin', '*')
              ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
              ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, Accept');
              
        } catch (\Exception $e) {
            Log::error('商品詳細取得エラー: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => '商品詳細データの取得に失敗しました',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500)->header('Access-Control-Allow-Origin', '*');
        }
    }
}