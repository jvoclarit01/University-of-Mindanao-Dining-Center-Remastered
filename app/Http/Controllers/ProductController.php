<?php
namespace App\Http\Controllers;
use App\Models\Product;
use App\Models\ProductAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
class ProductController extends Controller
{
    public function index(Request $request)
    {
        $search = trim($request->input('search'));
        $category = trim($request->input('category'));

        $query = Product::with('recipes');

        if ($search) {
            $query->where('name', 'LIKE', "%{$search}%");
        }

        if ($category && strtolower($category) !== 'all') {
            $query->where('category', $category);
        }

        $products = $query->paginate(5)->withQueryString();

        return view('Menu-Pricing', compact('products', 'search'));
    }

    public function waste(Request $request, Product $product)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1',
            'reason' => 'required|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $product->decrement('stock', $request->quantity);

            ProductAuditLog::create([
                'product_id'   => $product->id,
                'product_name' => $product->name,
                'user_id'      => Auth::id(),
                'action'       => "Wasted {$request->quantity} units. Reason: {$request->reason}",
                'old_price'    => $product->price,
                'new_price'    => null,
            ]);
            
            DB::commit();
            return redirect()->back()->with('success', 'Product stock marked as wasted.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Waste logging failed', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return redirect()->back()->withErrors(['error' => 'An unexpected error occurred during waste logging. Please try again.']);
        }
    }
    public function update(Request $request, Product $product)
    {
        $request->validate([
            'name'     => 'required|string|unique:products,name,' . $product->id,
            'category' => 'required|in:drinks,snacks,meals,ready_made',
            'price'    => 'required|numeric|min:0.01',
            // File upload hardening per UMDC-ISP-2026-02 §4.11.1 (RISK-009):
            // explicit allowlist of MIME types, 2 MB cap, sane dimension bounds
            // so a polyglot or oversized payload is rejected at the validator.
            'image'    => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png',
                'max:2048',
                'dimensions:min_width=64,min_height=64,max_width=2400,max_height=2400',
            ],
        ]);

        $oldValues = [
            'name' => $product->name,
            'category' => $product->category,
            'price' => (float)$product->price,
            'image' => $product->image,
        ];

        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
            $product->image = $imagePath;
        }

        $product->name     = $request->name;
        $product->category = $request->category;
        $product->price    = $request->price;

        // Threshold alerting per UMDC-ISP-2026-02 §4.3.b: WARN on >=10% price change
        $oldPrice = (float) $oldValues['price'];
        $newPrice = (float) $request->price;
        if ($oldPrice > 0 && abs(($newPrice - $oldPrice) / $oldPrice) >= 0.10) {
            Log::channel('stack')->warning('pricing.large-change', [
                'product_id'   => $product->id,
                'product_name' => $product->name,
                'old_price'    => $oldPrice,
                'new_price'    => $newPrice,
                'change_pct'   => round(($newPrice - $oldPrice) / $oldPrice * 100, 2),
                'user_id'      => Auth::id(),
            ]);
        }

        $product->save();

        $newValues = [
            'name' => $product->name,
            'category' => $product->category,
            'price' => (float)$product->price,
            'image' => $product->image,
        ];

        ProductAuditLog::create([
            'product_id'   => $product->id,
            'product_name' => $product->name, 
            'user_id'      => Auth::id(),
            'action'       => 'edited',
            'old_price'    => $oldValues['price'],
            'new_price'    => $newValues['price'],
            'old_values'   => $oldValues,
            'new_values'   => $newValues,
        ]);

        return redirect()->back()->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        $oldValues = [
            'name' => $product->name,
            'category' => $product->category,
            'price' => (float)$product->price,
            'image' => $product->image,
        ];

        ProductAuditLog::create([
            'product_id'   => $product->id,
            'product_name' => $product->name,
            'user_id'      => Auth::id(),
            'action'       => 'deleted',
            'old_price'    => $product->price,
            'new_price'    => null,
            'old_values'   => $oldValues,
            'new_values'   => null,
        ]);

        $product->delete();
        return redirect()->back()->with('success', 'Product deleted successfully.');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|unique:products,name',
            'category' => 'required|in:drinks,snacks,meals,ready_made',
            'price'    => 'required|numeric|min:0.01',
            // File upload hardening per UMDC-ISP-2026-02 §4.11.1 (RISK-009):
            // explicit allowlist of MIME types, 2 MB cap, sane dimension bounds
            // so a polyglot or oversized payload is rejected at the validator.
            'image'    => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png',
                'max:2048',
                'dimensions:min_width=64,min_height=64,max_width=2400,max_height=2400',
            ],
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');       
        }

        $product = Product::create([
            'name'     => $request->name,
            'category' => $request->category,
            'price'    => $request->price,
            'image'    => $imagePath,
        ]); 

        $newValues = [
            'name' => $product->name,
            'category' => $product->category,
            'price' => (float)$product->price,
            'image' => $product->image,
        ];

        ProductAuditLog::create([
            'product_id'   => $product->id,
            'product_name' => $product->name,
            'user_id'      => Auth::id(),
            'action'       => 'added',
            'old_price'    => null,
            'new_price'    => $product->price,
            'old_values'   => null,
            'new_values'   => $newValues,
        ]);

        return redirect()->back()->with('success', 'Item Added');
    }
}