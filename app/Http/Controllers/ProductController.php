<?php

namespace App\Http\Controllers;

use App\Ai\Agents\ProductAssistant;
use App\Ai\Agents\ProductSearchAssistant;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductSearchService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Ai\Enums\Lab;

class ProductController extends Controller
{
    /**
     * Display the create product form
     *
     * @return void
     */
    public function create()
    {
        return view('products.create');
    }

    public function generate(Request $request)
    {
        $validated = $request->validate([
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120', // Validate that an image is uploaded
        ]);

        // Handle the uploaded image and generate product information
        // You can use the ProductAssistant agent here to analyze the image and generate product details
        try {
            $productAssistant = new ProductAssistant();
            $response = $productAssistant->prompt(
                'Analyze the uploaded product image and generate accurate product information for an online store.',
                attachments: [
                    $validated['image'],
                ],
                provider: Lab::Gemini,
                model: 'gemini-3.5-flash-lite'
            );

            // Assuming the response contains product information
            $productInfo = [
                'title' => $response['title'],
                'description' => $response['description'],
                'price' => $response['price'],
                'category' => $response['category'],
            ];

            // Return the generated product information as JSON
            return response()->json([
                'success' => true,
                'data' => $productInfo,
            ]);

        } catch (\Throwable $e) {
            Log::error('Error generating product information: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Unable to generate product information. Please try again.',
            ], 500);
        }
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:1000',
            'price' => 'required|numeric|min:0|max:999999.99',
            'category' => 'required|string|max:255',
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120', // Validate that an image is uploaded
        ]);

        $categorySlug = Str::slug($validated['category']);

        if($categorySlug === '') {
            throw ValidationException::withMessages([
                'category' => 'The category field must contain valid characters.',
            ]);
        }

        $imagePath = null;

        try {
            $imagePath = $request->file('image')->store('products', 'public');

            if(!$imagePath) {
                throw new Exception('Failed to store the uploaded image.');
            }
            
            DB::transaction(function () use ($validated, $categorySlug, $imagePath) {
                $category = Category::firstOrCreate(['slug' => $categorySlug], ['name' => $validated['category']]);

                Product::create([
                    'title' => $validated['title'],
                    'description' => $validated['description'],
                    'price' => $validated['price'],
                    'category' => $validated['category'],
                    'image' => $imagePath,
                    'category_id' => $category->id,
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Product information stored successfully.',
            ]);

        } catch (\Throwable $e) {
            
            if($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }

            Log::error('Error storing product information: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Unable to store product information. Please try again.',
            ], 500);
        }
    }

    public function search(Request $request, ProductSearchService $productSearchService)
    {
        $validated = $request->validate([
            'message' => 'required|string|max:2000',
            'previous_criteria' => 'nullable|array',
        ]);

        try {
            $previousCriteria = $validated['previous_criteria'] ?? [];

            $prompt = "Previous search criteria:\n" 
            . json_encode($previousCriteria, JSON_PRETTY_PRINT) . "\n
            New User message: " . $validated['message']."\n
            update the previous search criteria according to the user's new message.\n
            preserve existing criteria unless the user changes or removes items.";

            $criteria = (new ProductSearchAssistant())->prompt(
                $prompt,
                provider: Lab::Gemini,
                model: 'gemini-3.5-flash-lite'
            );

            if($criteria['needs_clarification']) {
                return response()->json([
                    'success' => true,
                    'needs_clarification' => true,
                    'clarification_question' => $criteria['clarification_question'],
                    'criteria' => $criteria->toArray(),
                    'products' => [],
                ]);
            }

            $products = $productSearchService->search($criteria->toArray());

            return response()->json([
                'success' => true,
                'criteria' => $criteria->toArray(),
                'products' => ProductResource::collection($products),
            ]);

        } catch (\Throwable $e) {
            Log::error('Search products failed: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Unable to search products. Please try again.',
            ], 500);
        }
    }
}
