<?php
namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index(Request $r)
    {
        $products = Product::active()->with('category')
            ->when($r->query('c'), fn ($q, $c) => $q->whereHas('category', fn ($x) => $x->where('slug', $c)))
            ->when($r->query('q'), fn ($q, $s) => $q->where('name', 'like', '%' . $s . '%'))
            ->orderByRaw('CASE WHEN stock = 0 THEN 1 ELSE 0 END')->latest()->get();
        return view('catalog', ['products' => $products, 'categories' => Category::orderBy('name')->get()]);
    }

    public function show(Product $product)
    {
        abort_unless($product->status === 'active', 404);
        return view('product', ['product' => $product->load('merchant.merchantProfile')]);
    }
}
